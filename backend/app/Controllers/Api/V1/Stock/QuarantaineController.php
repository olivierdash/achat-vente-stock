<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stock;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\AuthService;
use App\Domain\Stock\QuarantaineService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\HTTP\ResponseInterface;

class QuarantaineController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->executer(fn (): array => (new QuarantaineService())->lister());
    }

    public function sortir($id = null): ResponseInterface
    {
        return $this->executer(function () use ($id): array {
            $json = $this->request->getJSON(true) ?? [];
            $decision = $json['decision'] ?? null;
            $commentaire = $json['commentaire'] ?? null;

            if (! is_string($decision)) {
                throw new RegleMetierException('DECISION_INVALIDE', 'Une décision valide est obligatoire.');
            }
            if ($commentaire !== null && ! is_string($commentaire)) {
                throw new RegleMetierException('COMMENTAIRE_INVALIDE', 'Le commentaire doit être une chaîne de caractères.');
            }

            (new QuarantaineService())->sortir(
                (int) $id,
                (int) ((new AuthService())->utilisateurCourant()['id_utilisateur'] ?? 0),
                $decision,
                $commentaire,
            );

            return ['id_lot' => (int) $id, 'statut' => $decision];
        });
    }
}
