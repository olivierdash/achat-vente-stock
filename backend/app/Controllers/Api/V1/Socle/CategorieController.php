<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\CatalogueService;
use CodeIgniter\HTTP\ResponseInterface;

class CategorieController extends BaseApiController
{
    private CatalogueService $service;

    public function __construct()
    {
        $this->service = new CatalogueService();
    }

    public function index(): ResponseInterface
    {
        return $this->executer(fn () => $this->service->listerCategories());
    }

    public function creer(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($data) {
            $id = $this->service->creerCategorie($data);
            return $this->service->trouverCategorie($id);
        }, 201);
    }

    public function modifier(int $id): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($id, $data) {
            $this->service->modifierCategorie($id, $data);
            return $this->service->trouverCategorie($id);
        });
    }

    public function definirDepartements(int $id): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($id, $data) {
            $this->service->definirCategoriesDepartement($id, $data['departements'] ?? []);
            return ['ok' => true];
        });
    }
}