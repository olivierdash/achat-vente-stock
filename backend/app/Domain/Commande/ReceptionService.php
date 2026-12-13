<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Exceptions\RegleMetierException;
use App\Models\Commande\BonLivraisonLigneModel;
use App\Models\Commande\BonLivraisonModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use RuntimeException;
use Throwable;

/**
 * Réception : pour l'instant, uniquement la saisie du BL (bon de livraison).
 * Le BL garde la parole du fournisseur ; le BR (branche "reception") gardera notre constat.
 */
class ReceptionService
{
    private BaseConnection $db;
    private BonLivraisonModel $blModel;
    private BonLivraisonLigneModel $blLigneModel;

    private ?object $audit;
    private ?object $notification;

    public function __construct(
        ?object $audit = null,
        ?object $notification = null,
        ?BaseConnection $db = null,
        ?BonLivraisonModel $blModel = null,
        ?BonLivraisonLigneModel $blLigneModel = null
    ) {
        $this->audit        = $audit;
        $this->notification = $notification;
        $this->db           = $db ?? \Config\Database::connect();
        $this->blModel      = $blModel ?? new BonLivraisonModel();
        $this->blLigneModel = $blLigneModel ?? new BonLivraisonLigneModel();
    }

    /**
     * Saisit un BL : ce que le fournisseur annonce avoir livré.
     *
     * @param array<int, array{id_bc_ligne:int|string, quantite_annoncee:string|int|float}> $lignes
     */
    public function saisirLivraison(
        int $idBc,
        string $refFournisseur,
        string $dateLivraison,
        array $lignes,
        int $idUtilisateur
    ): int {
        $refFournisseur = trim($refFournisseur);
        if ($refFournisseur === '' || mb_strlen($refFournisseur) > 50) {
            throw new RegleMetierException('REFERENCE_BL_INVALIDE', 'La référence du bon de livraison est obligatoire (50 caractères maximum).');
        }

        $date = DateTimeImmutable::createFromFormat('Y-m-d', $dateLivraison);
        if ($date === false || $date->format('Y-m-d') !== $dateLivraison) {
            throw new RegleMetierException('DATE_INVALIDE', 'La date de livraison doit être au format AAAA-MM-JJ.');
        }

        if ($lignes === []) {
            throw new RegleMetierException('LIGNES_REQUISES', 'Le bon de livraison doit contenir au moins une ligne.');
        }

        $this->db->transBegin();

        try {
            $bc = $this->db->table('bon_commande')->where('id_bc', $idBc)->get()->getRowArray();
            if ($bc === null) {
                throw new RegleMetierException('BC_INTROUVABLE', 'Bon de commande introuvable.', 404);
            }
            if (in_array($bc['statut'], ['CLOTURE', 'ANNULE'], true)) {
                throw new RegleMetierException('BC_NON_RECEPTIONNABLE', 'Ce bon de commande est clôturé ou annulé.');
            }

            $doublon = $this->blModel
                ->where('id_bc', $idBc)
                ->where('reference_fournisseur', $refFournisseur)
                ->first();
            if ($doublon !== null) {
                throw new RegleMetierException('BL_DEJA_SAISI', 'Ce bon de livraison a déjà été saisi pour cette commande.');
            }

            $vues     = [];
            $normales = [];

            foreach ($lignes as $l) {
                $idLigne  = (int) ($l['id_bc_ligne'] ?? 0);
                $quantite = (string) ($l['quantite_annoncee'] ?? '');

                if (! preg_match('/^\d+(\.\d{1,3})?$/', $quantite)) {
                    throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité annoncée doit être un nombre positif ou nul (3 décimales maximum).');
                }
                if (in_array($idLigne, $vues, true)) {
                    throw new RegleMetierException('LIGNE_EN_DOUBLE', 'Une ligne de commande apparaît deux fois dans le bon de livraison.');
                }

                $ligneBc = $this->db->table('bon_commande_ligne')
                    ->where('id_bc_ligne', $idLigne)
                    ->where('id_bc', $idBc)
                    ->get()->getRowArray();
                if ($ligneBc === null) {
                    throw new RegleMetierException('LIGNE_HORS_COMMANDE', 'Une ligne du bon de livraison n\'appartient pas à cette commande.');
                }
                if ($ligneBc['statut_ligne'] !== 'OUVERTE') {
                    throw new RegleMetierException('LIGNE_NON_OUVERTE', 'Une ligne de la commande est déjà clôturée ou annulée.');
                }

                $vues[]     = $idLigne;
                $normales[] = ['id_bc_ligne' => $idLigne, 'quantite_annoncee' => bcadd($quantite, '0', 3)];
            }

            $idBl = (int) $this->blModel->insert([
                'id_bc'                 => $idBc,
                'reference_fournisseur' => $refFournisseur,
                'date_livraison'        => $dateLivraison,
                'id_saisi_par'          => $idUtilisateur,
            ], true);

            foreach ($normales as $n) {
                $this->blLigneModel->insert([
                    'id_bl'             => $idBl,
                    'id_bc_ligne'       => $n['id_bc_ligne'],
                    'quantite_annoncee' => $n['quantite_annoncee'],
                ]);
            }

            $this->audit()->log($idUtilisateur, 'BL_SAISI', 'BON_LIVRAISON', $idBl, [
                'id_bc'                 => $idBc,
                'reference_fournisseur' => $refFournisseur,
                'nb_lignes'             => count($normales),
            ]);

            $this->notification()->notifierRole(
                'MAGASINIER',
                'INFO',
                'Livraison annoncée (BL ' . $refFournisseur . ') pour la commande ' . $bc['reference'] . '.',
                'BON_LIVRAISON',
                $idBl,
                $idUtilisateur
            );

            $this->db->transCommit();

            return $idBl;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /** @return array<int, array<string, mixed>> */
    public function listerLivraisons(?int $idBc = null): array
    {
        $b = $this->db->table('bon_livraison bl')
            ->select('bl.*, bc.reference AS reference_bc, f.nom AS fournisseur_nom')
            ->join('bon_commande bc', 'bc.id_bc = bl.id_bc')
            ->join('fournisseur f', 'f.id_fournisseur = bc.id_fournisseur')
            ->orderBy('bl.id_bl', 'DESC');

        if ($idBc !== null && $idBc > 0) {
            $b->where('bl.id_bc', $idBc);
        }

        return $b->get()->getResultArray();
    }

    /** @return array<string, mixed> */
    public function obtenirLivraison(int $idBl): array
    {
        $bl = $this->db->table('bon_livraison bl')
            ->select('bl.*, bc.reference AS reference_bc')
            ->join('bon_commande bc', 'bc.id_bc = bl.id_bc')
            ->where('bl.id_bl', $idBl)
            ->get()->getRowArray();

        if ($bl === null) {
            throw new RegleMetierException('BL_INTROUVABLE', 'Bon de livraison introuvable.', 404);
        }

        $bl['lignes'] = $this->db->table('bon_livraison_ligne x')
            ->select('x.*, p.nom AS produit_nom, p.unite')
            ->join('bon_commande_ligne l', 'l.id_bc_ligne = x.id_bc_ligne')
            ->join('produit p', 'p.id_produit = l.id_produit')
            ->where('x.id_bl', $idBl)
            ->get()->getResultArray();

        return $bl;
    }

    // ------------------------------------------------------------------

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
            throw new RuntimeException("La classe $classe n'existe pas.");
        }

        return new $classe();
    }
}