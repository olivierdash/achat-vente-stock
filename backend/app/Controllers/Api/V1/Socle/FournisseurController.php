<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\CatalogueService;
use CodeIgniter\HTTP\ResponseInterface;

class FournisseurController extends BaseApiController
{
    private CatalogueService $service;

    public function __construct()
    {
        $this->service = new CatalogueService();
    }

    public function index(): ResponseInterface
    {
        return $this->executer(fn () => $this->service->listerFournisseurs());
    }

    public function creer(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($data) {
            $id = $this->service->creerFournisseur($data);
            return $this->service->trouverFournisseur($id);
        }, 201);
    }

    public function modifier(int $id): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($id, $data) {
            $this->service->modifierFournisseur($id, $data);
            return $this->service->trouverFournisseur($id);
        });
    }

    public function desactiver(int $id): ResponseInterface
    {
        return $this->executer(function () use ($id) {
            $this->service->desactiverFournisseur($id);
            return ['id_fournisseur' => $id, 'actif' => false];
        });
    }
}