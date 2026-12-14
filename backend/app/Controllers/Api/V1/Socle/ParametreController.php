<?php

namespace App\Controllers\Api\V1\Socle;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\ParametreService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\HTTP\ResponseInterface;

class ParametreController extends BaseApiController
{
    private ParametreService $service;

    public function __construct()
    {
        $this->service = new ParametreService();
    }

    public function index(): ResponseInterface
    {
        return $this->executer(fn () => $this->service->lister());
    }

    public function modifier(string $cle): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];
        return $this->executer(function () use ($cle, $data) {
            if (!array_key_exists('valeur', $data)) {
                throw new RegleMetierException('VALEUR_MANQUANTE', 'Le champ valeur est obligatoire');
            }
            $this->service->set($cle, (string) $data['valeur']);
            return ['cle' => $cle, 'valeur' => $this->service->get($cle)];
        });
    }
}