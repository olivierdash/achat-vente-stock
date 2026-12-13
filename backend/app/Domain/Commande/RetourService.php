<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Exceptions\RegleMetierException;
use App\Models\Commande\BonRetourModel;
use App\Models\Commande\SurplusConserveModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Bons de retour (section 7.2 et 7.3 du document métier).
 *
 * Dépendances d'autres modules (injectables pour les tests) :
 *  - StockService::deplacer(...)                                  [Mino]
 *  - DemandeAchatService::creerRegularisation(...)                [Fana]
 *  - NumeroService, AuditService, NotificationService             [Olivier]
 */
class RetourService
{
    private const ACTIFS    = ['PROPOSE', 'ACCEPTE'];
    private const MOTIFS    = ['SURPLUS', 'QUALITE', 'AUTRE'];
    private const DECISIONS = ['RELANCER', 'A_NOS_FRAIS', 'GARDER', 'REBUT'];

    private BaseConnection $db;
    private BonRetourModel $retourModel;
    private SurplusConserveModel $surplusModel;

    private ?object $stock;
    private ?object $demandeAchat;
    private ?object $numero;
    private ?object $audit;
    private ?object $notification;

    public function __construct(
        ?object $stock = null,
        ?object $demandeAchat = null,
        ?object $numero = null,
        ?object $audit = null,
        ?object $notification = null,
        ?BaseConnection $db = null,
        ?BonRetourModel $retourModel = null,
        ?SurplusConserveModel $surplusModel = null
    ) {
        $this->stock         = $stock;
        $this->demandeAchat  = $demandeAchat;
        $this->numero        = $numero;
        $this->audit         = $audit;
        $this->notification  = $notification;
        $this->db            = $db ?? \Config\Database::connect();
        $this->retourModel   = $retourModel ?? new BonRetourModel();
        $this->surplusModel  = $surplusModel ?? new SurplusConserveModel();
    }

    // ------------------------------------------------------------------
    // Création (appelée par ReceptionService::validerReception)
    // ------------------------------------------------------------------

    /**
     * Crée un bon de retour (statut PROPOSE).
     * date_limite = date de réception + délai de retour du fournisseur ;
     * si cette date est déjà passée : demain.
     */
    public function creerRetour(int $idBrLigne, string $quantite, string $motif): int
    {
        $this->verifierQuantite($quantite);
        if (! in_array($motif, self::MOTIFS, true)) {
            throw new RegleMetierException('MOTIF_INVALIDE', 'Le motif du retour est invalide (SURPLUS, QUALITE ou AUTRE).');
        }

        return $this->transaction(function () use ($idBrLigne, $quantite, $motif): int {
            $brl = $this->db->table('bon_reception_ligne brl')
                ->select('brl.id_br_ligne, br.date_reception, l.id_produit, bc.id_fournisseur, f.delai_retour_jours')
                ->join('bon_reception br', 'br.id_br = brl.id_br')
                ->join('bon_commande_ligne l', 'l.id_bc_ligne = brl.id_bc_ligne')
                ->join('bon_commande bc', 'bc.id_bc = l.id_bc')
                ->join('fournisseur f', 'f.id_fournisseur = bc.id_fournisseur')
                ->where('brl.id_br_ligne', $idBrLigne)
                ->get()->getRowArray();

            if ($brl === null) {
                throw new RegleMetierException('LIGNE_RECEPTION_INTROUVABLE', 'Ligne de réception introuvable.', 404);
            }

            $aujourdhui = new DateTimeImmutable('today');
            $limite     = (new DateTimeImmutable($brl['date_reception']))
                ->setTime(0, 0)
                ->modify('+' . (int) $brl['delai_retour_jours'] . ' days');
            if ($limite < $aujourdhui) {
                $limite = $aujourdhui->modify('+1 day');
            }

            $reference = (string) $this->numero()->suivant('RET');

            $idRetour = (int) $this->retourModel->insert([
                'reference'      => $reference,
                'id_br_ligne'    => $idBrLigne,
                'id_fournisseur' => (int) $brl['id_fournisseur'],
                'quantite'       => bcadd($quantite, '0', 3),
                'motif'          => $motif,
                'statut'         => 'PROPOSE',
                'date_limite'    => $limite->format('Y-m-d'),
            ], true);

            $this->audit()->log(null, 'RETOUR_CREE', 'BON_RETOUR', $idRetour, [
                'reference'   => $reference,
                'quantite'    => bcadd($quantite, '0', 3),
                'motif'       => $motif,
                'date_limite' => $limite->format('Y-m-d'),
            ]);

            $this->notification()->notifierRole(
                'MAGASINIER',
                'INFO',
                'Nouveau bon de retour ' . $reference . ' (' . $motif . ') : ' . bcadd($quantite, '0', 3) . ' à retourner avant le ' . $limite->format('d/m/Y') . '.',
                'BON_RETOUR',
                $idRetour
            );

            return $idRetour;
        });
    }

    // ------------------------------------------------------------------
    // Décisions du magasinier
    // ------------------------------------------------------------------

    /** Accepter le retour : on convient d'une date d'enlèvement. Pas de facture. */
    public function accepterRetour(int $idRetour, string $dateEnlevementPrevue, int $idUtilisateur): void
    {
        $date = $this->dateValide($dateEnlevementPrevue);
        if ($date < date('Y-m-d')) {
            throw new RegleMetierException('DATE_PASSEE', 'La date d\'enlèvement ne peut pas être dans le passé.');
        }

        $this->transaction(function () use ($idRetour, $date, $idUtilisateur): void {
            $this->charger($idRetour);

            $this->transition($idRetour, self::ACTIFS, [
                'statut'                 => 'ACCEPTE',
                'date_enlevement_prevue' => $date,
            ]);

            $this->audit()->log($idUtilisateur, 'RETOUR_ACCEPTE', 'BON_RETOUR', $idRetour, [
                'date_enlevement_prevue' => $date,
            ]);
        });
    }

    /** Le fournisseur a enlevé la marchandise : la quantité sort du compteur « à retourner ». */
    public function confirmerEnlevement(int $idRetour, int $idUtilisateur): void
    {
        $this->transaction(function () use ($idRetour, $idUtilisateur): void {
            $retour = $this->charger($idRetour);

            if ($retour['statut'] !== 'ACCEPTE') {
                throw new RegleMetierException(
                    'RETOUR_NON_ACCEPTE',
                    'Le retour doit d\'abord être accepté (avec une date d\'enlèvement) avant de confirmer l\'enlèvement.'
                );
            }

            $this->transition($idRetour, ['ACCEPTE'], [
                'statut'          => 'CLOTURE',
                'date_cloture'    => date('Y-m-d H:i:s'),
                'id_confirme_par' => $idUtilisateur,
            ]);

            $this->stock()->deplacer(
                (int) $retour['id_produit'],
                'A_RETOURNER',
                null,
                (string) $retour['quantite'],
                'RETOUR',
                $idRetour,
                $idUtilisateur
            );

            $this->audit()->log($idUtilisateur, 'RETOUR_ENLEVE', 'BON_RETOUR', $idRetour, [
                'quantite' => $retour['quantite'],
            ]);
        });
    }

    /**
     * Garder le surplus : c'est un nouvel achat. Crée une demande de régularisation
     * (un seul proforma) qui suit le circuit de validation. Le retour passe à REFUSE.
     */
    public function garderSurplus(int $idRetour, int $idUtilisateur): void
    {
        $this->transaction(function () use ($idRetour, $idUtilisateur): void {
            $this->garderSurplusInterne($idRetour, $idUtilisateur);
        });
    }

    /**
     * Décision après dépassement du délai : RELANCER, A_NOS_FRAIS, GARDER ou REBUT.
     */
    public function deciderRetourEnRetard(
        int $idRetour,
        string $decision,
        ?string $commentaire,
        ?string $nouvelleDate,
        int $idUtilisateur
    ): void {
        if (! in_array($decision, self::DECISIONS, true)) {
            throw new RegleMetierException('DECISION_INVALIDE', 'Décision invalide (RELANCER, A_NOS_FRAIS, GARDER ou REBUT).');
        }

        $commentaire = $commentaire !== null ? trim($commentaire) : null;
        if ($commentaire === '') {
            $commentaire = null;
        }

        $this->transaction(function () use ($idRetour, $decision, $commentaire, $nouvelleDate, $idUtilisateur): void {
            $retour = $this->charger($idRetour);

            if (! in_array($retour['statut'], self::ACTIFS, true)) {
                throw new RegleMetierException('RETOUR_DEJA_TRAITE', 'Ce retour est déjà traité.', 409);
            }
            if ($retour['date_limite'] >= date('Y-m-d')) {
                throw new RegleMetierException('RETOUR_PAS_EN_RETARD', 'Le délai de ce retour n\'est pas encore dépassé.');
            }

            $details = ['decision' => $decision];

            switch ($decision) {
                case 'RELANCER':
                    $date = $this->dateFuture($nouvelleDate);
                    $this->transition($idRetour, self::ACTIFS, [
                        'date_limite'      => $date,
                        'rappel_envoye'    => 0,
                        'id_escalade_vers' => null,
                        'date_escalade'    => null,
                        'commentaire'      => $commentaire ?? $retour['commentaire'],
                    ]);
                    $details['nouvelle_date_limite'] = $date;
                    break;

                case 'A_NOS_FRAIS':
                    $date = $this->dateFuture($nouvelleDate);
                    $this->transition($idRetour, self::ACTIFS, [
                        'statut'                 => 'ACCEPTE',
                        'date_limite'            => $date,
                        'date_enlevement_prevue' => $date,
                        'rappel_envoye'          => 0,
                        'id_escalade_vers'       => null,
                        'date_escalade'          => null,
                        'commentaire'            => trim('Renvoi à nos frais. ' . ($commentaire ?? '')),
                    ]);
                    $details['date_enlevement_prevue'] = $date;
                    break;

                case 'GARDER':
                    $this->garderSurplusInterne($idRetour, $idUtilisateur);
                    break;

                case 'REBUT':
                    if ($commentaire === null) {
                        throw new RegleMetierException(
                            'COMMENTAIRE_REQUIS',
                            'Le rebut exige un commentaire (accord écrit du fournisseur).'
                        );
                    }
                    $this->transition($idRetour, self::ACTIFS, [
                        'statut'          => 'CLOTURE',
                        'date_cloture'    => date('Y-m-d H:i:s'),
                        'id_confirme_par' => $idUtilisateur,
                        'commentaire'     => 'REBUT : ' . $commentaire,
                    ]);
                    $this->stock()->deplacer(
                        (int) $retour['id_produit'],
                        'A_RETOURNER',
                        null,
                        (string) $retour['quantite'],
                        'REBUT',
                        $idRetour,
                        $idUtilisateur
                    );
                    $details['perte'] = bcmul((string) $retour['quantite'], (string) $retour['prix_unitaire'], 2);
                    break;
            }

            if ($commentaire !== null) {
                $details['commentaire'] = $commentaire;
            }

            $this->audit()->log($idUtilisateur, 'RETOUR_' . $decision, 'BON_RETOUR', $idRetour, $details);
        });
    }

    // ------------------------------------------------------------------
    // Écouteurs des événements demande.validee / demande.rejetee
    // ------------------------------------------------------------------

    /** La régularisation est validée : le surplus devient du stock disponible et facturable. */
    public function surDemandeValidee(int $idDemande): void
    {
        $surplus = $this->surplusEnValidation($idDemande);
        if ($surplus === []) {
            return; // demande d'achat ordinaire : rien à faire
        }

        $idUtilisateur = $this->decideurDeLaDemande($idDemande);

        $this->transaction(function () use ($surplus, $idUtilisateur, $idDemande): void {
            foreach ($surplus as $s) {
                $this->db->table('surplus_conserve')
                    ->where('id_surplus', (int) $s['id_surplus'])
                    ->where('statut', 'EN_VALIDATION')
                    ->update(['statut' => 'CONFIRME', 'date_decision' => date('Y-m-d H:i:s')]);

                if ($this->db->affectedRows() < 1) {
                    continue; // déjà traité
                }

                $this->stock()->deplacer(
                    (int) $s['id_produit'],
                    'A_RETOURNER',
                    'DISPONIBLE',
                    (string) $s['quantite'],
                    'SURPLUS',
                    (int) $s['id_surplus'],
                    $idUtilisateur
                );

                $this->audit()->log($idUtilisateur, 'SURPLUS_CONFIRME', 'SURPLUS_CONSERVE', (int) $s['id_surplus'], [
                    'id_demande_achat' => $idDemande,
                    'quantite'         => $s['quantite'],
                ]);
            }
        });
    }

    /** La régularisation est rejetée : le retour redevient obligatoire (ACCEPTE). */
    public function surDemandeRejetee(int $idDemande): void
    {
        $surplus = $this->surplusEnValidation($idDemande);
        if ($surplus === []) {
            return;
        }

        $this->transaction(function () use ($surplus, $idDemande): void {
            foreach ($surplus as $s) {
                $this->db->table('surplus_conserve')
                    ->where('id_surplus', (int) $s['id_surplus'])
                    ->where('statut', 'EN_VALIDATION')
                    ->update(['statut' => 'REJETE', 'date_decision' => date('Y-m-d H:i:s')]);

                if ($this->db->affectedRows() < 1) {
                    continue;
                }

                $this->db->table('bon_retour')
                    ->where('id_retour', (int) $s['id_retour'])
                    ->where('statut', 'REFUSE')
                    ->update(['statut' => 'ACCEPTE']);

                $this->audit()->log(null, 'SURPLUS_REJETE', 'SURPLUS_CONSERVE', (int) $s['id_surplus'], [
                    'id_demande_achat' => $idDemande,
                    'id_retour'        => (int) $s['id_retour'],
                ]);

                $message = 'Régularisation rejetée : le surplus (retour #' . (int) $s['id_retour'] . ') doit être retourné au fournisseur.';
                $this->notification()->notifierRole('ACHAT', 'INFO', $message, 'BON_RETOUR', (int) $s['id_retour']);
                $this->notification()->notifierRole('MAGASINIER', 'INFO', $message, 'BON_RETOUR', (int) $s['id_retour']);
            }
        });
    }

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public function lister(?string $statut = null): array
    {
        $b = $this->db->table('bon_retour r')
            ->select('r.*, l.id_produit, p.nom AS produit_nom, p.unite, f.nom AS fournisseur_nom')
            ->join('bon_reception_ligne brl', 'brl.id_br_ligne = r.id_br_ligne')
            ->join('bon_commande_ligne l', 'l.id_bc_ligne = brl.id_bc_ligne')
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->join('fournisseur f', 'f.id_fournisseur = r.id_fournisseur')
            ->orderBy('r.id_retour', 'DESC');

        if ($statut !== null && $statut !== '') {
            $b->where('r.statut', $statut);
        }

        $rows = $b->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['en_retard'] = $this->estEnRetard($r);
        }
        unset($r);

        return $rows;
    }

    /** @return array<string, mixed> */
    public function obtenir(int $idRetour): array
    {
        $retour              = $this->charger($idRetour);
        $retour['en_retard'] = $this->estEnRetard($retour);
        $retour['surplus']   = $this->db->table('surplus_conserve sc')
            ->select('sc.*, da.reference AS reference_demande')
            ->join('demande_achat da', 'da.id_demande_achat = sc.id_demande_achat')
            ->where('sc.id_retour', $idRetour)
            ->get()->getRowArray();

        return $retour;
    }

    // ------------------------------------------------------------------
    // Interne
    // ------------------------------------------------------------------

    private function garderSurplusInterne(int $idRetour, int $idUtilisateur): void
    {
        $retour = $this->charger($idRetour);

        if ($retour['motif'] !== 'SURPLUS') {
            throw new RegleMetierException('GARDER_IMPOSSIBLE', 'Seul un surplus peut être conservé.');
        }

        $this->transition($idRetour, self::ACTIFS, ['statut' => 'REFUSE']);

        $idDemande = (int) $this->demandeAchat()->creerRegularisation(
            $idRetour,
            (int) $retour['id_produit'],
            (string) $retour['quantite'],
            (int) $retour['id_fournisseur'],
            (string) $retour['prix_unitaire'],
            $idUtilisateur
        );

        $idSurplus = (int) $this->surplusModel->insert([
            'id_retour'        => $idRetour,
            'id_br_ligne'      => (int) $retour['id_br_ligne'],
            'id_demande_achat' => $idDemande,
            'quantite'         => (string) $retour['quantite'],
            'statut'           => 'EN_VALIDATION',
        ], true);

        $this->audit()->log($idUtilisateur, 'SURPLUS_GARDE', 'BON_RETOUR', $idRetour, [
            'id_demande_achat' => $idDemande,
            'id_surplus'       => $idSurplus,
            'quantite'         => $retour['quantite'],
        ]);
    }

    /** @return array<string, mixed> */
    private function charger(int $idRetour): array
    {
        $retour = $this->db->table('bon_retour r')
            ->select('r.*, l.id_produit, l.prix_unitaire, l.id_bc_ligne, p.nom AS produit_nom, p.unite, f.nom AS fournisseur_nom')
            ->join('bon_reception_ligne brl', 'brl.id_br_ligne = r.id_br_ligne')
            ->join('bon_commande_ligne l', 'l.id_bc_ligne = brl.id_bc_ligne')
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->join('fournisseur f', 'f.id_fournisseur = r.id_fournisseur')
            ->where('r.id_retour', $idRetour)
            ->get()->getRowArray();

        if ($retour === null) {
            throw new RegleMetierException('RETOUR_INTROUVABLE', 'Bon de retour introuvable.', 404);
        }

        return $retour;
    }

    /**
     * Mise à jour CONDITIONNELLE : ne s'applique que si le statut est encore l'un des statuts de départ.
     * Le premier qui décide l'emporte.
     *
     * @param string[]             $depuis
     * @param array<string, mixed> $donnees
     */
    private function transition(int $idRetour, array $depuis, array $donnees): void
    {
        $this->db->table('bon_retour')
            ->where('id_retour', $idRetour)
            ->whereIn('statut', $depuis)
            ->update($donnees);

        if ($this->db->affectedRows() < 1) {
            throw new RegleMetierException('RETOUR_DEJA_TRAITE', 'Ce retour est déjà traité.', 409);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function surplusEnValidation(int $idDemande): array
    {
        return $this->db->table('surplus_conserve sc')
            ->select('sc.*, l.id_produit')
            ->join('bon_reception_ligne brl', 'brl.id_br_ligne = sc.id_br_ligne')
            ->join('bon_commande_ligne l', 'l.id_bc_ligne = brl.id_bc_ligne')
            ->where('sc.id_demande_achat', $idDemande)
            ->where('sc.statut', 'EN_VALIDATION')
            ->get()->getResultArray();
    }

    /** Dernier validateur de la demande ; à défaut, le demandeur (le journal de stock exige un utilisateur). */
    private function decideurDeLaDemande(int $idDemande): int
    {
        $etape = $this->db->table('etape_validation')
            ->select('id_validateur_reel')
            ->where('id_demande_achat', $idDemande)
            ->where('decision', 'VALIDEE')
            ->where('id_validateur_reel IS NOT NULL', null, false)
            ->orderBy('ordre', 'DESC')
            ->get(1)->getRowArray();

        if ($etape !== null) {
            return (int) $etape['id_validateur_reel'];
        }

        $demande = $this->db->table('demande_achat')
            ->select('id_demandeur')
            ->where('id_demande_achat', $idDemande)
            ->get()->getRowArray();

        return (int) ($demande['id_demandeur'] ?? 0);
    }

    /** @param array<string, mixed> $retour */
    private function estEnRetard(array $retour): bool
    {
        return in_array($retour['statut'], self::ACTIFS, true) && $retour['date_limite'] < date('Y-m-d');
    }

    private function verifierQuantite(string $quantite): void
    {
        if (! preg_match('/^\d+(\.\d{1,3})?$/', $quantite) || bccomp($quantite, '0', 3) <= 0) {
            throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité doit être un nombre strictement positif (3 décimales maximum).');
        }
    }

    private function dateValide(?string $date): string
    {
        $d = $date !== null ? DateTimeImmutable::createFromFormat('Y-m-d', $date) : false;
        if ($d === false || $d->format('Y-m-d') !== $date) {
            throw new RegleMetierException('DATE_INVALIDE', 'La date doit être au format AAAA-MM-JJ.');
        }

        return $date;
    }

    private function dateFuture(?string $date): string
    {
        $date = $this->dateValide($date);
        if ($date <= date('Y-m-d')) {
            throw new RegleMetierException('DATE_INVALIDE', 'La nouvelle date doit être postérieure à aujourd\'hui.');
        }

        return $date;
    }

    /** @return mixed */
    private function transaction(callable $action)
    {
        $this->db->transBegin();

        try {
            $resultat = $action();
            $this->db->transCommit();

            return $resultat;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function stock(): object
    {
        return $this->stock ??= $this->resoudre('\\App\\Domain\\Stock\\StockService');
    }

    private function demandeAchat(): object
    {
        return $this->demandeAchat ??= $this->resoudre('\\App\\Domain\\Demande\\DemandeAchatService');
    }

    private function numero(): object
    {
        return $this->numero ??= $this->resoudre('\\App\\Domain\\Socle\\NumeroService');
    }

    private function audit(): object
    {
        return $this->audit ??= $this->resoudre('\\App\\Domain\\Socle\\AuditService');
    }

    private function notification(): object
    {
        return $this->notification ??= $this->resoudre('\\App\\Domain\\Socle\\NotificationService');
    }

    private function resoudre(string $classe): object
    {
        if (! class_exists($classe)) {
            throw new RuntimeException("La classe $classe n'existe pas encore (module d'un autre propriétaire).");
        }

        return new $classe();
    }
}