<?php

declare(strict_types=1);

namespace App\Domain\Stock;

use App\Domain\Socle\AuditService;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\ReclamationModel;
use CodeIgniter\Database\BaseConnection;
use RuntimeException;
use Throwable;

class ReclamationService
{
    private const TYPES = ['DETERIORATION', 'MAUVAISE_QUALITE', 'AUTRE'];
    private const STATUTS = ['OUVERTE', 'EN_COURS', 'RESOLUE', 'REJETEE'];

    private BaseConnection $db;
    private ReclamationModel $reclamations;
    private ?object $audit;

    public function __construct(
        ?object $audit = null,
        ?BaseConnection $db = null,
        ?ReclamationModel $reclamations = null,
    ) {
        $this->audit         = $audit;
        $this->db            = $db ?? \Config\Database::connect();
        $this->reclamations  = $reclamations ?? new ReclamationModel();
    }

    public function creer(
        int $idBcLigne,
        string $type,
        string $commentaire,
        ?string $quantite,
        int $idAuteur,
    ): int {
        if ($idBcLigne < 1 || $idAuteur < 1) {
            throw new RegleMetierException('RECLAMATION_INVALIDE', 'La ligne de commande ou l’auteur est invalide.');
        }

        if (! in_array($type, self::TYPES, true)) {
            throw new RegleMetierException('TYPE_RECLAMATION_INVALIDE', 'Le type de réclamation est invalide.');
        }

        $commentaire = trim($commentaire);
        if ($commentaire === '') {
            throw new RegleMetierException('COMMENTAIRE_REQUIS', 'Le commentaire de réclamation est obligatoire.');
        }

        $quantite = $this->validerQuantite($quantite);

        return $this->transaction(function () use ($idBcLigne, $type, $commentaire, $quantite, $idAuteur): int {
            if ($this->db->table('bon_commande_ligne')->where('id_bc_ligne', $idBcLigne)->countAllResults() !== 1) {
                throw new RegleMetierException('LIGNE_COMMANDE_INTROUVABLE', 'Ligne de commande introuvable.', 404);
            }

            $idReclamation = $this->reclamations->insert([
                'id_bc_ligne'        => $idBcLigne,
                'type'               => $type,
                'commentaire'        => $commentaire,
                'quantite_concernee' => $quantite,
                'statut'             => 'OUVERTE',
                'id_auteur'          => $idAuteur,
            ], true);

            if ($idReclamation === false || (int) $idReclamation < 1) {
                throw new RuntimeException('Impossible d’enregistrer la réclamation.');
            }

            $this->audit()->log($idAuteur, 'RECLAMATION_CREEE', 'RECLAMATION', (int) $idReclamation, [
                'id_bc_ligne' => $idBcLigne,
                'type'        => $type,
                'quantite'    => $quantite,
            ]);

            return (int) $idReclamation;
        });
    }

    public function changerStatut(
        int $idReclamation,
        string $statut,
        ?string $resolution,
        int $idUtilisateur,
    ): void {
        if ($idReclamation < 1 || $idUtilisateur < 1) {
            throw new RegleMetierException('RECLAMATION_INVALIDE', 'La réclamation ou l’utilisateur est invalide.');
        }

        if (! in_array($statut, self::STATUTS, true)) {
            throw new RegleMetierException('STATUT_RECLAMATION_INVALIDE', 'Le statut de réclamation est invalide.');
        }

        $resolution = $resolution === null ? null : trim($resolution);
        if ($resolution === '') {
            $resolution = null;
        }

        $this->transaction(function () use ($idReclamation, $statut, $resolution, $idUtilisateur): void {
            $reclamation = $this->reclamations->find($idReclamation);
            if ($reclamation === null) {
                throw new RegleMetierException('RECLAMATION_INTROUVABLE', 'Réclamation introuvable.', 404);
            }

            $dateResolution = in_array($statut, ['RESOLUE', 'REJETEE'], true)
                ? date('Y-m-d H:i:s')
                : null;
            $resultat = $this->db->table('reclamation')
                ->where('id_reclamation', $idReclamation)
                ->update([
                    'statut'          => $statut,
                    'resolution'      => $resolution,
                    'date_resolution' => $dateResolution,
                ]);
            if ($resultat === false) {
                throw new RuntimeException('Impossible de mettre à jour le statut de la réclamation.');
            }

            $this->audit()->log($idUtilisateur, 'RECLAMATION_STATUT_CHANGE', 'RECLAMATION', $idReclamation, [
                'ancien_statut' => $reclamation['statut'],
                'statut'        => $statut,
                'resolution'    => $resolution,
            ]);
        });
    }

    public function lister(): array
    {
        return $this->reclamations->listerAvecCommande();
    }

    private function validerQuantite(?string $quantite): ?string
    {
        if ($quantite === null || trim($quantite) === '') {
            return null;
        }

        $quantite = trim($quantite);
        if (
            ! preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D', $quantite)
            || bccomp($quantite, '0', 3) <= 0
        ) {
            throw new RegleMetierException(
                'QUANTITE_INVALIDE',
                'La quantité concernée doit être positive avec au plus trois décimales.',
            );
        }

        return bcadd($quantite, '0', 3);
    }

    private function transaction(callable $action): mixed
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Impossible de démarrer la transaction de réclamation.');
        }

        try {
            $resultat = $action();
            if ($this->db->transStatus() === false) {
                throw new RuntimeException('Une opération de la transaction de réclamation a échoué.');
            }
            if (! $this->db->transCommit()) {
                throw new RuntimeException('Impossible de valider la transaction de réclamation.');
            }

            return $resultat;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function audit(): object
    {
        return $this->audit ??= new AuditService();
    }
}
