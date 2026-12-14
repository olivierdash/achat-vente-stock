<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Commande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Commande\ReliquatService;
use App\Domain\Socle\AuthService;

class ReliquatController extends BaseApiController
{
    public function index()
    {
        return $this->executer(function () {
            $enRetard = (string) ($this->request->getGet('en_retard') ?? '') === '1';

            return (new ReliquatService())->lister($enRetard);
        });
    }

    public function decider($idBcLigne = null)
    {
        return $this->executer(function () use ($idBcLigne) {
            $json        = $this->request->getJSON(true) ?? [];
            $utilisateur = (new AuthService())->utilisateurCourant();

            (new ReliquatService())->deciderReliquat(
                (int) $idBcLigne,
                (string) ($json['decision'] ?? ''),
                isset($json['commentaire']) ? (string) $json['commentaire'] : null,
                isset($json['nouvelle_date']) ? (string) $json['nouvelle_date'] : null,
                (int) ($utilisateur['id_utilisateur'] ?? 0)
            );

            return ['id_bc_ligne' => (int) $idBcLigne];
        });
    }
}