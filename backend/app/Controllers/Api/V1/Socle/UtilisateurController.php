<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\AuthService;
use App\Domain\Socle\UtilisateurService;
use CodeIgniter\HTTP\ResponseInterface;

class UtilisateurController extends BaseApiController
{
    private UtilisateurService $service;

    public function __construct()
    {
        $this->service = new UtilisateurService();
    }

    public function index(): ResponseInterface
    {
        return $this->executer(fn () => $this->service->lister());
    }

    public function creer(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($data) {
            $id = $this->service->creer($data);
            return $this->service->trouver($id);
        }, 201);
    }

    public function modifier(int $id): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($id, $data) {
            $this->service->modifier($id, $data);
            return $this->service->trouver($id);
        });
    }

    public function desactiver(int $id): ResponseInterface
    {
        return $this->executer(function () use ($id) {
            $courant = (new AuthService())->utilisateurCourant();
            $idActuel = (int) ($courant['id_utilisateur'] ?? 0);
            $this->service->desactiver($id, $idActuel);
            return ['id_utilisateur' => $id, 'actif' => false];
        });
    }
}
