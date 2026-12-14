<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Exceptions\RegleMetierException;
use App\Models\Commande\BonCommandeLigneModel;
use App\Models\Commande\BonCommandeModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Bon de commande : création depuis une demande validée, statut, clôture.
 *
 * Dépendances d'autres modules (injectables pour les tests) :
 *  - StockService::deplacer(...)                       [Mino]
 *  - DemandeAchatService::marquerCommandee/cloturer()  [Fana]
 *  - NumeroService::suivant('BC')                      [Olivier]
 *  - AuditService::log(...)                            [Olivier]
 */
class BonCommandeService
{
    private BaseConnection $db;
    private BonCommandeModel $bcModel;
    private BonCommandeLigneModel $ligneModel;

    private ?object $stock;
    private ?object $demandeAchat;
    private ?object $numero;
    private ?object $audit;

    public function __construct(
        ?object $stock = null,
        ?object $demandeAchat = null,
        ?object $numero = null,
        ?object $audit = null,
        ?BaseConnection $db = null,
        ?BonCommandeModel $bcModel = null,
        ?BonCommandeLigneModel $ligneModel = null
    ) {
        $this->stock        = $stock;
        $this->demandeAchat = $demandeAchat;
        $this->numero       = $numero;
        $this->audit        = $audit;
        $this->db           = $db ?? \Config\Database::connect();
        $this->bcModel      = $bcModel ?? new BonCommandeModel();
        $this->ligneModel   = $ligneModel ?? new BonCommandeLigneModel();
    }

    // ------------------------------------------------------------------
    // Création
    // ------------------------------------------------------------------

    /**
     * Crée le BC d'une demande VALIDEE. Prix, fournisseur et délai de
     * paiement sont COPIÉS du proforma choisi.
     */
    public function creerDepuisDemande(int $idDemande, int $idUtilisateur): int
    {
        $this->db->transBegin();

        try {
            $demande = $this->db->table('demande_achat da')
                ->select('da.id_demande_achat, da.id_proforma_choisi, s.libelle AS statut')
                ->join('statut_demande_achat s', 's.id_statut = da.id_statut')
                ->where('da.id_demande_achat', $idDemande)
                ->get()->getRowArray();

            if ($demande === null) {
                throw new RegleMetierException('DEMANDE_INTROUVABLE', 'Demande d\'achat introuvable.', 404);
            }
            if ($demande['statut'] !== 'VALIDEE') {
                throw new RegleMetierException(
                    'DEMANDE_NON_VALIDEE',
                    'Le bon de commande ne peut être créé que pour une demande validée.'
                );
            }
            if ($demande['id_proforma_choisi'] === null) {
                throw new RegleMetierException('PROFORMA_NON_CHOISI', 'Aucun proforma n\'a été choisi pour cette demande.');
            }

            $existe = $this->bcModel->where('id_demande_achat', $idDemande)->first();
            if ($existe !== null) {
                throw new RegleMetierException('BC_DEJA_CREE', 'Un bon de commande existe déjà pour cette demande.');
            }

            $proforma = $this->db->table('proforma')
                ->where('id_proforma', (int) $demande['id_proforma_choisi'])
                ->get()->getRowArray();

            if ($proforma === null) {
                throw new RegleMetierException('PROFORMA_INTROUVABLE', 'Proforma choisi introuvable.');
            }

            $lignes = $this->db->table('demande_achat_ligne l')
                ->select('l.id_produit, l.quantite_a_acheter, pl.prix_unitaire')
                ->join('proforma_ligne pl', 'pl.id_ligne = l.id_ligne AND pl.id_proforma = ' . (int) $proforma['id_proforma'])
                ->where('l.id_demande_achat', $idDemande)
                ->where('l.quantite_a_acheter >', 0)
                ->get()->getResultArray();

            if ($lignes === []) {
                throw new RegleMetierException('AUCUNE_LIGNE', 'Aucune ligne à commander pour cette demande.');
            }

            $datePromise = (new DateTimeImmutable('today'))
                ->modify('+' . (int) $proforma['delai_livraison_jours'] . ' days')
                ->format('Y-m-d');

            $reference = (string) $this->numero()->suivant('BC');

            $idBc = (int) $this->bcModel->insert([
                'reference'            => $reference,
                'id_demande_achat'     => $idDemande,
                'id_fournisseur'       => (int) $proforma['id_fournisseur'],
                'id_emetteur'          => $idUtilisateur,
                'delai_paiement_jours' => (int) $proforma['delai_paiement_jours'],
                'statut'               => 'EMIS',
            ], true);

            foreach ($lignes as $l) {
                $this->ligneModel->insert([
                    'id_bc'              => $idBc,
                    'id_produit'         => (int) $l['id_produit'],
                    'quantite_commandee' => $l['quantite_a_acheter'],
                    'prix_unitaire'      => $l['prix_unitaire'],
                    'date_promise'       => $datePromise,
                    'statut_ligne'       => 'OUVERTE',
                ]);

                $this->stock()->deplacer(
                    (int) $l['id_produit'],
                    null,
                    'EN_ROUTE',
                    (string) $l['quantite_a_acheter'],
                    'BC',
                    $idBc,
                    $idUtilisateur
                );
            }

            $this->demandeAchat()->marquerCommandee($idDemande);

            $this->audit()->log($idUtilisateur, 'BC_CREE', 'BON_COMMANDE', $idBc, [
                'reference'        => $reference,
                'id_demande_achat' => $idDemande,
                'nb_lignes'        => count($lignes),
            ]);

            $this->db->transCommit();

            return $idBc;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // Lecture
    // ------------------------------------------------------------------

    /** @return array<int, array<string, mixed>> */
    public function lister(?string $statut = null): array
    {
        $b = $this->db->table('bon_commande bc')
            ->select('bc.*, f.nom AS fournisseur_nom, da.reference AS reference_demande')
            ->select('(SELECT SUM(l.quantite_commandee * l.prix_unitaire) FROM bon_commande_ligne l WHERE l.id_bc = bc.id_bc) AS montant_total', false)
            ->join('fournisseur f', 'f.id_fournisseur = bc.id_fournisseur')
            ->join('demande_achat da', 'da.id_demande_achat = bc.id_demande_achat')
            ->orderBy('bc.id_bc', 'DESC');

        if ($statut !== null && $statut !== '') {
            $b->where('bc.statut', $statut);
        }

        return $b->get()->getResultArray();
    }

    /** @return array<string, mixed> le BC avec ses lignes */
    public function obtenir(int $idBc): array
    {
        $bc = $this->db->table('bon_commande bc')
            ->select('bc.*, f.nom AS fournisseur_nom')
            ->join('fournisseur f', 'f.id_fournisseur = bc.id_fournisseur')
            ->where('bc.id_bc', $idBc)
            ->get()->getRowArray();

        if ($bc === null) {
            throw new RegleMetierException('BC_INTROUVABLE', 'Bon de commande introuvable.', 404);
        }

        $bc['lignes'] = $this->db->table('bon_commande_ligne l')
            ->select('l.*, p.code AS produit_code, p.nom AS produit_nom, p.unite')
            ->select('GREATEST(l.quantite_commandee - l.quantite_acceptee_cumulee, 0) AS reliquat', false)
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->where('l.id_bc', $idBc)
            ->orderBy('l.id_bc_ligne')
            ->get()->getResultArray();

        return $bc;
    }

    // ------------------------------------------------------------------
    // Suivi du statut et clôture
    // ------------------------------------------------------------------

    /** Vrai s'il reste au moins une ligne OUVERTE (réceptions à venir). */
    public function aLigneOuverte(int $idBc): bool
    {
        return $this->ligneModel
            ->where('id_bc', $idBc)
            ->where('statut_ligne', 'OUVERTE')
            ->countAllResults() > 0;
    }

    /** Recalcule EMIS / PARTIELLEMENT_RECU / RECU / ANNULE. Ne touche pas un BC CLOTURE. */
    public function majStatutBc(int $idBc): void
    {
        $bc = $this->bcModel->find($idBc);
        if ($bc === null) {
            throw new RegleMetierException('BC_INTROUVABLE', 'Bon de commande introuvable.', 404);
        }
        if (in_array($bc['statut'], ['CLOTURE', 'ANNULE'], true)) {
            return;
        }

        $lignes = $this->ligneModel->where('id_bc', $idBc)->findAll();
        if ($lignes === []) {
            return;
        }

        $toutesAnnulees = true;
        $aucuneOuverte  = true;
        $aReception     = false;

        foreach ($lignes as $l) {
            if ($l['statut_ligne'] !== 'ANNULEE') {
                $toutesAnnulees = false;
            }
            if ($l['statut_ligne'] === 'OUVERTE') {
                $aucuneOuverte = false;
            }
            if (bccomp((string) $l['quantite_acceptee_cumulee'], '0', 3) > 0) {
                $aReception = true;
            }
        }

        if ($toutesAnnulees) {
            $nouveau = 'ANNULE';
        } elseif ($aucuneOuverte) {
            $nouveau = 'RECU';
        } elseif ($aReception) {
            $nouveau = 'PARTIELLEMENT_RECU';
        } else {
            $nouveau = 'EMIS';
        }

        if ($nouveau !== $bc['statut']) {
            $this->bcModel->update($idBc, ['statut' => $nouveau]);
        }
    }

    /**
     * Clôture le BC si : plus aucune ligne ouverte ET au moins une facture
     * ET toutes les factures PAYEE ou ANNULEE (au moins une PAYEE).
     * Puis clôture la demande d'achat.
     */
    public function cloturerSiTermine(int $idBc): void
    {
        $bc = $this->bcModel->find($idBc);
        if ($bc === null) {
            throw new RegleMetierException('BC_INTROUVABLE', 'Bon de commande introuvable.', 404);
        }
        if ($bc['statut'] === 'CLOTURE' || $bc['statut'] === 'ANNULE') {
            return;
        }
        if ($this->aLigneOuverte($idBc)) {
            return;
        }

        $nonSoldees = $this->db->table('facture')
            ->where('id_bc', $idBc)
            ->whereNotIn('statut', ['PAYEE', 'ANNULEE'])
            ->countAllResults();
        if ($nonSoldees > 0) {
            return;
        }

        $payees = $this->db->table('facture')
            ->where('id_bc', $idBc)
            ->where('statut', 'PAYEE')
            ->countAllResults();
        if ($payees === 0) {
            return;
        }

        $this->db->transBegin();
        try {
            $this->bcModel->update($idBc, ['statut' => 'CLOTURE']);
            $this->demandeAchat()->cloturer((int) $bc['id_demande_achat']);
            $this->audit()->log(null, 'BC_CLOTURE', 'BON_COMMANDE', $idBc, []);
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    // ------------------------------------------------------------------
    // Dépendances d'autres modules (résolues à l'usage)
    // ------------------------------------------------------------------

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

    private function resoudre(string $classe): object
    {
        if (! class_exists($classe)) {
            throw new RuntimeException("La classe $classe n'existe pas encore (module d'un autre propriétaire).");
        }

        return new $classe();
    }
}