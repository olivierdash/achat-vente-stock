<?php

namespace App\Domain\Stock;

use App\Exceptions\RegleMetierException;
use App\Models\Stock\ReservationModel;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use RuntimeException;
use Throwable;

class ReservationService
{
    private ReservationModel $reservations;
    private StockService $stockService;
    private BaseConnection $db;

    public function __construct(
        ?ReservationModel $reservations = null,
        ?StockService $stockService = null,
        ?BaseConnection $db = null,
    ) {
        $this->reservations = $reservations ?? new ReservationModel();
        $this->stockService = $stockService ?? new StockService();
        $this->db            = $db ?? Database::connect();
    }

    public function reserver(int $idProduit, string $quantite, int $idDemandeur, ?string $motif): int
    {
        $this->validerNouvelleReservation($idProduit, $quantite, $idDemandeur, $motif);

        return $this->dansUneTransaction(function () use ($idProduit, $quantite, $idDemandeur, $motif): int {
            $utilisateur = $this->db->table('utilisateur')
                ->select('id_departement')
                ->where('id_utilisateur', $idDemandeur)
                ->get()
                ->getRowArray();

            if ($utilisateur === null) {
                throw new RegleMetierException(
                    'DEMANDEUR_INTROUVABLE',
                    'Le demandeur indiqué est introuvable.',
                    404,
                );
            }

            $stock = $this->stockService->lire($idProduit);
            $utilisable = bcsub($stock['disponible'], $stock['reserve'], 3);

            if (bccomp($utilisable, $quantite, 3) < 0) {
                throw new RegleMetierException(
                    'STOCK_INSUFFISANT',
                    'Le stock utilisable est insuffisant pour cette réservation.',
                );
            }

            $idReservation = $this->reservations->insert([
                'id_produit'     => $idProduit,
                'quantite'       => $quantite,
                'id_demandeur'   => $idDemandeur,
                'id_departement' => (int) $utilisateur['id_departement'],
                'motif'          => $motif === null || trim($motif) === '' ? null : trim($motif),
                'statut'         => 'ACTIVE',
            ]);

            if ($idReservation === false) {
                throw new RuntimeException('Impossible d’enregistrer la réservation.');
            }

            $idReservation = (int) $idReservation;
            try {
                $this->stockService->deplacer(
                    $idProduit,
                    null,
                    'RESERVE',
                    $quantite,
                    'RESERVATION',
                    $idReservation,
                    $idDemandeur,
                );
            } catch (RegleMetierException $e) {
                if ($e->codeErreur() !== 'RESERVE_SUPERIEUR_DISPONIBLE') {
                    throw $e;
                }

                throw new RegleMetierException(
                    'STOCK_INSUFFISANT',
                    'Le stock utilisable est insuffisant pour cette réservation.',
                );
            }

            return $idReservation;
        });
    }

    public function liberer(int $idReservation, int $idUtilisateur): void
    {
        $this->validerIdentifiants($idReservation, $idUtilisateur);

        $this->dansUneTransaction(function () use ($idReservation, $idUtilisateur): void {
            $reservation = $this->reservationActive($idReservation);

            if (! $this->reservations->cloturerActive($idReservation, 'LIBEREE')) {
                throw new RegleMetierException(
                    'RESERVATION_NON_ACTIVE',
                    'Cette réservation n’est plus active.',
                );
            }

            $this->stockService->deplacer(
                (int) $reservation['id_produit'],
                'RESERVE',
                null,
                (string) $reservation['quantite'],
                'RESERVATION',
                $idReservation,
                $idUtilisateur,
            );
        });
    }

    public function consommer(int $idReservation, int $idUtilisateur): void
    {
        $this->validerIdentifiants($idReservation, $idUtilisateur);

        $this->dansUneTransaction(function () use ($idReservation, $idUtilisateur): void {
            $reservation = $this->reservationActive($idReservation);

            if (! $this->reservations->cloturerActive($idReservation, 'CONSOMMEE')) {
                throw new RegleMetierException(
                    'RESERVATION_NON_ACTIVE',
                    'Cette réservation n’est plus active.',
                );
            }

            $idProduit = (int) $reservation['id_produit'];
            $quantite  = (string) $reservation['quantite'];

            $this->stockService->deplacer(
                $idProduit,
                'RESERVE',
                null,
                $quantite,
                'RESERVATION',
                $idReservation,
                $idUtilisateur,
            );
            $this->stockService->deplacer(
                $idProduit,
                'DISPONIBLE',
                null,
                $quantite,
                'RESERVATION',
                $idReservation,
                $idUtilisateur,
            );
        });
    }

    private function reservationActive(int $idReservation): array
    {
        $reservation = $this->reservations->find($idReservation);

        if ($reservation === null) {
            throw new RegleMetierException('RESERVATION_INTROUVABLE', 'La réservation est introuvable.', 404);
        }

        if ($reservation['statut'] !== 'ACTIVE') {
            throw new RegleMetierException('RESERVATION_NON_ACTIVE', 'Cette réservation n’est plus active.');
        }

        return $reservation;
    }

    private function validerNouvelleReservation(
        int $idProduit,
        string $quantite,
        int $idDemandeur,
        ?string $motif,
    ): void {
        if ($idProduit < 1 || $idDemandeur < 1) {
            throw new RegleMetierException('RESERVATION_INVALIDE', 'Le produit ou le demandeur indiqué est invalide.');
        }

        if (
            ! preg_match('/^\d{1,9}(?:\.\d{1,3})?$/D', $quantite)
            || bccomp($quantite, '0', 3) <= 0
        ) {
            throw new RegleMetierException(
                'QUANTITE_INVALIDE',
                'La quantité doit être positive et comporter au plus trois décimales.',
            );
        }

        if ($motif !== null && mb_strlen($motif) > 255) {
            throw new RegleMetierException('MOTIF_INVALIDE', 'Le motif ne peut pas dépasser 255 caractères.');
        }
    }

    private function validerIdentifiants(int $idReservation, int $idUtilisateur): void
    {
        if ($idReservation < 1 || $idUtilisateur < 1) {
            throw new RegleMetierException('RESERVATION_INVALIDE', 'La réservation ou l’utilisateur indiqué est invalide.');
        }
    }

    private function dansUneTransaction(callable $action): mixed
    {
        if (! $this->db->transBegin()) {
            throw new RuntimeException('Impossible de démarrer la transaction de réservation.');
        }

        try {
            $resultat = $action();

            if (! $this->db->transCommit()) {
                throw new RuntimeException('Impossible de valider la transaction de réservation.');
            }

            return $resultat;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }
}
