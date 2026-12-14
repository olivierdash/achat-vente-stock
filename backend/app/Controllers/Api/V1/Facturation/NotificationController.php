<?php

namespace App\Controllers\Api\V1\Facturation;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\AuthService;
use App\Domain\Socle\NotificationService;
use App\Exceptions\RegleMetierException;

class NotificationController extends BaseApiController
{
    protected NotificationService $notificationService;

    public function __construct()
    {
        $this->notificationService = new NotificationService();
    }

    public function index()
    {
        return $this->executer(fn () => $this->notificationService->lister($this->idUtilisateur()));
    }

    public function nombreNonLues()
    {
        return $this->executer(fn () => [
            'nombre' => $this->notificationService->nombreNonLues($this->idUtilisateur()),
        ]);
    }

    public function marquerLue(int $id)
    {
        return $this->executer(function () use ($id) {
            $this->notificationService->marquerLue($id, $this->idUtilisateur());

            return ['message' => 'Notification marquée comme lue.'];
        });
    }

    public function toutLire()
    {
        return $this->executer(function () {
            $this->notificationService->toutMarquerLu($this->idUtilisateur());

            return ['message' => 'Toutes les notifications ont été lues.'];
        });
    }

    private function idUtilisateur(): int
    {
        $utilisateur = (new AuthService())->utilisateurCourant();
        $idUtilisateur = (int) ($utilisateur['id_utilisateur'] ?? 0);

        if ($idUtilisateur < 1) {
            throw new RegleMetierException('NON_AUTORISE', 'Connexion requise.', 401);
        }

        return $idUtilisateur;
    }
}
