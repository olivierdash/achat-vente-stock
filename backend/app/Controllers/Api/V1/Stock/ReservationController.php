<?php

namespace App\Controllers\Api\V1\Stock;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Stock\ReservationService;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\ReservationModel;

class ReservationController extends BaseApiController
{
    private ReservationService $reservationService;
    private ReservationModel $reservationModel;

    public function __construct()
    {
        $this->reservationService = new ReservationService();
        $this->reservationModel   = model(ReservationModel::class);
    }

    public function index()
    {
        return $this->executer(fn (): array => $this->reservationModel->lister());
    }

    public function creer()
    {
        return $this->executer(function (): array {
            $payload = $this->request->getJSON(true);
            $idDemandeur = $this->idUtilisateurCourant();

            if (! is_array($payload)) {
                throw new RegleMetierException('REQUETE_INVALIDE', 'Le corps JSON de la réservation est invalide.');
            }

            $idProduit = $this->entierPositif($payload['id_produit'] ?? null, 'produit');
            $quantite  = $payload['quantite'] ?? null;

            if (! is_string($quantite) && ! is_int($quantite)) {
                throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité doit être une chaîne numérique.');
            }

            $motif = $payload['motif'] ?? null;

            if ($motif !== null && ! is_string($motif)) {
                throw new RegleMetierException('MOTIF_INVALIDE', 'Le motif indiqué est invalide.');
            }

            return ['id_reservation' => $this->reservationService->reserver(
                $idProduit,
                (string) $quantite,
                $idDemandeur,
                $motif,
            )];
        }, 201);
    }

    public function liberer(int $idReservation)
    {
        return $this->executer(function () use ($idReservation): array {
            $this->reservationService->liberer($idReservation, $this->idUtilisateurCourant());

            return ['message' => 'La réservation a été libérée.'];
        });
    }

    public function consommer(int $idReservation)
    {
        return $this->executer(function () use ($idReservation): array {
            $this->reservationService->consommer($idReservation, $this->idUtilisateurCourant());

            return ['message' => 'La réservation a été consommée.'];
        });
    }

    private function idUtilisateurCourant(): int
    {
        $idUtilisateur = $this->request->getStage('user_id');

        if ((! is_string($idUtilisateur) && ! is_int($idUtilisateur)) || (int) $idUtilisateur < 1) {
            throw new RegleMetierException('JETON_ABSENT', 'Connexion requise.', 401);
        }

        return (int) $idUtilisateur;
    }

    private function entierPositif(mixed $valeur, string $champ): int
    {
        if (
            (! is_int($valeur) && (! is_string($valeur) || ! ctype_digit($valeur)))
            || (int) $valeur < 1
        ) {
            throw new RegleMetierException('REQUETE_INVALIDE', 'L’identifiant du ' . $champ . ' doit être positif.');
        }

        return (int) $valeur;
    }
}
