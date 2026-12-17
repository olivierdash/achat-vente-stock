<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\UtilisateurService;
use CodeIgniter\HTTP\ResponseInterface;

class UtilisateurController extends BaseApiController
{
    private UtilisateurService $service;

    public function __construct()
    {
        $this->service = new UtilisateurService();
    }

    /**
     * GET /api/v1/utilisateurs
     */
    public function index(): ResponseInterface
    {
        return $this->executer(fn (): array => $this->service->lister());
    }
}
