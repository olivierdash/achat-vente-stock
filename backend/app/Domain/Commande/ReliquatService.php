<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Reliquat = commandé mais pas encore accepté (section 7.4 du document métier).
 * Décisions : RELANCER, ANNULER_RESTE, COMMANDER_AILLEURS.
 *
 * Dépendances d'autres modules (injectables pour les tests) :
 *  - StockService::deplacer(...)                    [Mino]
 *  - DemandeAchatService::creerBrouillon(...)       [Fana]
 *  - ParametreService::getInt('MAX_RELANCES')       [Olivier]
 *  - AuditService::log(...)                         [Olivier]
 *  - BonCommandeService::majStatutBc(...)           [Aristide]
 */
class ReliquatService
{
    private const DECISIONS = ['RELANCER', 'ANNULER_RESTE', 'COMMANDER_AILLEURS'];

    private BaseConnection $db;

    private ?object $stock;
    private ?object $demandeAchat;
    private ?object $audit;
    private ?object $parametre;
    private ?object $bonCommande;

    public function __construct(
        ?object $stock = null,
        ?object $demandeAchat = null,
        ?object $audit = null,
        ?object $parametre = null,
        ?object $bonCommande = null,
        ?BaseConnection $db = null
    ) {
        $this->stock        = $stock;
        $this->demandeAchat = $demandeAchat;
        $this->audit        = $audit;
        $this->parametre    = $parametre;
        $this->bonCommande  = $bonCommande;
        $this->db           = $db ?? \Config\Database::connect();
    }

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /**
     * Lignes OUVERTES qui ont encore un reste à livrer.
     *
     * @return array<int, array<string, mixed>>
     */
    public function lister(bool $enRetardSeulement = false): array
    {
        $b = $this->db->table('bon_commande_ligne l')
            ->select('l.id_bc_ligne, l.id_bc, l.id_produit, l.quantite_commandee, l.quantite_acceptee_cumulee')
            ->select('l.prix_unitaire, l.date_promise, l.nb_relances')
            ->select('bc.reference AS reference_bc, f.nom AS fournisseur_nom, p.nom AS produit_nom, p.unite')
            ->select('GREATEST(l.quantite_commandee - l.quantite_acceptee_cumulee, 0) AS reliquat', false)
            ->join('bon_commande bc', 'bc.id_bc = l.id_bc')
            ->join('fournisseur f', 'f.id_fournisseur = bc.id_fournisseur')
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->where('l.statut_ligne', 'OUVERTE')
            ->whereNotIn('bc.statut', ['CLOTURE', 'ANNULE'])
            ->where('l.quantite_commandee > l.quantite_acceptee_cumulee', null, false)
            ->orderBy('l.date_promise')
            ->orderBy('l.id_bc_ligne');

        if ($enRetardSeulement) {
            $b->where('l.date_promise <', date('Y-m-d'));
        }

        $max  = $this->maxRelances();
        $rows = $b->get()->getResultArray();

        foreach ($rows as &$r) {
            $r['budget_a_liberer']   = bcmul((string) $r['reliquat'], (string) $r['prix_unitaire'], 2);
            $r['en_retard']          = $r['date_promise'] < date('Y-m-d');
            $r['partiel']            = bccomp((string) $r['quantite_acceptee_cumulee'], '0', 3) > 0;
            $r['max_relances']       = $max;
            $r['relances_restantes'] = max(0, $max - (int) $r['nb_relances']);
        }
        unset($r);

        return $rows;
    }

    // ------------------------------------------------------------------
    // Décisions
    // ------------------------------------------------------------------

    public function deciderReliquat(
        int $idBcLigne,
        string $decision,
        ?string $commentaire,
        ?string $nouvelleDate,
        int $idUtilisateur
    ): void {
        if (! in_array($decision, self::DECISIONS, true)) {
            throw new RegleMetierException('DECISION_INVALIDE', 'Décision invalide (RELANCER, ANNULER_RESTE ou COMMANDER_AILLEURS).');
        }

        $commentaire = $commentaire !== null ? trim($commentaire) : null;
        if ($commentaire === '') {
            $commentaire = null;
        }

        $this->transaction(function () use ($idBcLigne, $decision, $commentaire, $nouvelleDate, $idUtilisateur): void {
            $ligne = $this->chargerLigneOuverte($idBcLigne);

            switch ($decision) {
                case 'RELANCER':
                    $this->relancer($ligne, $commentaire, $nouvelleDate, $idUtilisateur);
                    break;

                case 'ANNULER_RESTE':
                    $this->annulerResteInterne($ligne, $idUtilisateur, $commentaire);
                    break;

                case 'COMMANDER_AILLEURS':
                    $reliquat = $this->annulerResteInterne($ligne, $idUtilisateur, $commentaire);

                    $motif = $commentaire
                        ?? 'Reliquat de ' . $reliquat . ' ' . $ligne['unite'] . ' non livré par ' . $ligne['fournisseur_nom']
                        . ' (commande ' . $ligne['reference_bc'] . ')';

                    $idBrouillon = (int) $this->demandeAchat()->creerBrouillon(
                        (int) $ligne['id_produit'],
                        $reliquat,
                        'NORMALE',
                        $motif,
                        $idUtilisateur
                    );

                    $this->audit()->log($idUtilisateur, 'RELIQUAT_COMMANDE_AILLEURS', 'BON_COMMANDE_LIGNE', $idBcLigne, [
                        'id_demande_brouillon' => $idBrouillon,
                        'quantite'             => $reliquat,
                        'motif'                => $motif,
                    ]);
                    break;
            }
        });
    }

    /**
     * Annule le reste à livrer : « en route » diminue, la ligne est close,
     * le budget libéré (reliquat x prix) est indiqué dans l'audit.
     */
    public function annulerReste(int $idBcLigne, int $idUtilisateur): void
    {
        $this->transaction(function () use ($idBcLigne, $idUtilisateur): void {
            $ligne = $this->chargerLigneOuverte($idBcLigne);
            $this->annulerResteInterne($ligne, $idUtilisateur, null);
        });
    }

    // ------------------------------------------------------------------
    // Interne
    // ------------------------------------------------------------------

    /** @param array<string, mixed> $ligne */
    private function relancer(array $ligne, ?string $commentaire, ?string $nouvelleDate, int $idUtilisateur): void
    {
        $max     = $this->maxRelances();
        $relance = (int) $ligne['nb_relances'];

        if ($relance >= $max) {
            throw new RegleMetierException(
                'RELANCES_EPUISEES',
                'Le nombre maximal de relances (' . $max . ') est atteint : il faut annuler le reste ou commander ailleurs.'
            );
        }

        $date = $this->dateFuture($nouvelleDate);

        // Mise à jour conditionnelle : le premier qui décide l'emporte.
        $this->db->table('bon_commande_ligne')
            ->where('id_bc_ligne', (int) $ligne['id_bc_ligne'])
            ->where('statut_ligne', 'OUVERTE')
            ->where('nb_relances', $relance)
            ->update([
                'date_promise'           => $date,
                'nb_relances'            => $relance + 1,
                'rappel_reliquat_envoye' => 0,
                'id_escalade_vers'       => null,
                'date_escalade'          => null,
            ]);

        if ($this->db->affectedRows() < 1) {
            throw new RegleMetierException('RELIQUAT_DEJA_TRAITE', 'Ce reliquat vient d\'être traité par quelqu\'un d\'autre.', 409);
        }

        $details = [
            'ancienne_date' => $ligne['date_promise'],
            'nouvelle_date' => $date,
            'nb_relances'   => $relance + 1,
            'max_relances'  => $max,
        ];
        if ($commentaire !== null) {
            $details['commentaire'] = $commentaire;
        }

        $this->audit()->log($idUtilisateur, 'RELIQUAT_RELANCE', 'BON_COMMANDE_LIGNE', (int) $ligne['id_bc_ligne'], $details);
    }

    /**
     * @param array<string, mixed> $ligne
     * @return string le reliquat annulé (3 décimales)
     */
    private function annulerResteInterne(array $ligne, int $idUtilisateur, ?string $commentaire): string
    {
        $idBcLigne = (int) $ligne['id_bc_ligne'];

        // Un lot en quarantaine fait encore partie du « en route » : on ne coupe pas le reste dessous.
        $lots = $this->db->table('lot_quarantaine lq')
            ->join('bon_reception_ligne brl', 'brl.id_br_ligne = lq.id_br_ligne')
            ->where('brl.id_bc_ligne', $idBcLigne)
            ->where('lq.statut', 'EN_COURS')
            ->countAllResults();
        if ($lots > 0) {
            throw new RegleMetierException(
                'QUARANTAINE_EN_COURS',
                'Un lot de cette ligne est encore en quarantaine : décidez d\'abord de son sort.'
            );
        }

        $reliquat = $this->reliquat($ligne);
        $budget   = bcmul($reliquat, (string) $ligne['prix_unitaire'], 2);

        // Rien reçu du tout : la ligne est ANNULEE ; sinon elle est CLOTUREE.
        $nouveauStatut = bccomp((string) $ligne['quantite_acceptee_cumulee'], '0', 3) > 0 ? 'CLOTUREE' : 'ANNULEE';

        $this->db->table('bon_commande_ligne')
            ->where('id_bc_ligne', $idBcLigne)
            ->where('statut_ligne', 'OUVERTE')
            ->update(['statut_ligne' => $nouveauStatut]);

        if ($this->db->affectedRows() < 1) {
            throw new RegleMetierException('RELIQUAT_DEJA_TRAITE', 'Ce reliquat vient d\'être traité par quelqu\'un d\'autre.', 409);
        }

        $this->stock()->deplacer(
            (int) $ligne['id_produit'],
            'EN_ROUTE',
            null,
            $reliquat,
            'RELIQUAT_ANNULE',
            $idBcLigne,
            $idUtilisateur
        );

        $this->bonCommande()->majStatutBc((int) $ligne['id_bc']);

        $details = [
            'quantite_annulee' => $reliquat,
            'prix_unitaire'    => $ligne['prix_unitaire'],
            'budget_libere'    => $budget,
            'statut_ligne'     => $nouveauStatut,
        ];
        if ($commentaire !== null) {
            $details['commentaire'] = $commentaire;
        }

        $this->audit()->log($idUtilisateur, 'RELIQUAT_ANNULE', 'BON_COMMANDE_LIGNE', $idBcLigne, $details);

        return $reliquat;
    }

    /** @return array<string, mixed> */
    private function chargerLigneOuverte(int $idBcLigne): array
    {
        $ligne = $this->db->query(
            'SELECT l.*, bc.reference AS reference_bc, bc.statut AS statut_bc, bc.id_emetteur,
                    f.nom AS fournisseur_nom, p.nom AS produit_nom, p.unite
               FROM bon_commande_ligne l
               JOIN bon_commande bc ON bc.id_bc = l.id_bc
               JOIN fournisseur f ON f.id_fournisseur = bc.id_fournisseur
               JOIN produit p ON p.id_produit = l.id_produit
              WHERE l.id_bc_ligne = ?
                FOR UPDATE',
            [$idBcLigne]
        )->getRowArray();

        if ($ligne === null) {
            throw new RegleMetierException('LIGNE_INTROUVABLE', 'Ligne de commande introuvable.', 404);
        }
        if ($ligne['statut_ligne'] !== 'OUVERTE' || in_array($ligne['statut_bc'], ['CLOTURE', 'ANNULE'], true)) {
            throw new RegleMetierException('LIGNE_NON_OUVERTE', 'Cette ligne de commande est déjà clôturée ou annulée.', 409);
        }
        if (bccomp($this->reliquat($ligne), '0', 3) <= 0) {
            throw new RegleMetierException('AUCUN_RELIQUAT', 'Cette ligne n\'a plus de reste à livrer.');
        }

        return $ligne;
    }

    /** @param array<string, mixed> $ligne */
    private function reliquat(array $ligne): string
    {
        $r = bcsub((string) $ligne['quantite_commandee'], (string) $ligne['quantite_acceptee_cumulee'], 3);

        return bccomp($r, '0', 3) > 0 ? $r : '0.000';
    }

    private function maxRelances(): int
    {
        return (int) $this->parametre()->getInt('MAX_RELANCES');
    }

    private function dateFuture(?string $date): string
    {
        $d = $date !== null && $date !== '' ? DateTimeImmutable::createFromFormat('Y-m-d', $date) : false;
        if ($d === false || $d->format('Y-m-d') !== $date) {
            throw new RegleMetierException('DATE_INVALIDE', 'La nouvelle date promise est obligatoire (format AAAA-MM-JJ).');
        }
        if ($date <= date('Y-m-d')) {
            throw new RegleMetierException('DATE_INVALIDE', 'La nouvelle date promise doit être postérieure à aujourd\'hui.');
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

    private function audit(): object
    {
        return $this->audit ??= $this->resoudre('\\App\\Domain\\Socle\\AuditService');
    }

    private function parametre(): object
    {
        return $this->parametre ??= $this->resoudre('\\App\\Domain\\Socle\\ParametreService');
    }

    private function bonCommande(): object
    {
        return $this->bonCommande ??= $this->resoudre('\\App\\Domain\\Commande\\BonCommandeService');
    }

    private function resoudre(string $classe): object
    {
        if (! class_exists($classe)) {
            throw new RuntimeException("La classe $classe n'existe pas encore (module d'un autre propriétaire).");
        }

        return new $classe();
    }
}