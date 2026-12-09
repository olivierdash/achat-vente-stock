<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\ProduitService;
use CodeIgniter\HTTP\ResponseInterface;

class ProduitController extends BaseApiController
{
    private ProduitService $service;

    public function __construct()
    {
        $this->service = new ProduitService();
    }

    /**
     * GET /api/v1/produits?id_departement=2
     */
    public function index(): ResponseInterface
    {
        return $this->executer(function (): array {
            $filtre = $this->request->getGet('id_departement');

            $idDepartement = $filtre === null || $filtre === ''
                ? null
                : $this->entier($filtre, 'id_departement');

            return $this->service->lister($idDepartement);
        });
    }
}
