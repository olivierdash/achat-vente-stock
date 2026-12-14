<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\DepartementService;
use CodeIgniter\HTTP\ResponseInterface;

class DepartementController extends BaseApiController
{
    private DepartementService $service;

    public function __construct()
    {
        $this->service = new DepartementService();
    }

    public function index(): ResponseInterface
    {
        return $this->executer(fn () => $this->service->lister());
    }

    public function creer(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($data) {
            $id = $this->service->creer(
                (string) ($data['titre'] ?? ''),
                isset($data['id_departement_parent']) ? (int) $data['id_departement_parent'] : null
            );
            if (isset($data['id_manager']) && $data['id_manager'] !== null) {
                $this->service->definirManager($id, (int) $data['id_manager']);
            }
            return $this->service->trouver($id);
        }, 201);
    }

    public function modifier(int $id): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($id, $data) {
            $this->service->modifier(
                $id,
                (string) ($data['titre'] ?? ''),
                isset($data['id_departement_parent']) ? (int) $data['id_departement_parent'] : null
            );
            return $this->service->trouver($id);
        });
    }

    public function changerManager(int $id): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($id, $data) {
            $idManager = isset($data['id_manager']) && $data['id_manager'] !== null
                ? (int) $data['id_manager']
                : null;
            $this->service->definirManager($id, $idManager);
            return $this->service->trouver($id);
        });
    }
}