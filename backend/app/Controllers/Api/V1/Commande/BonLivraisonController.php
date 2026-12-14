<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Commande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Commande\ReceptionService;
use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;

class BonLivraisonController extends BaseApiController
{
    public function index()
    {
        return $this->executer(function () {
            $idBc = (int) ($this->request->getGet('id_bc') ?? 0);

            return (new ReceptionService())->listerLivraisons($idBc > 0 ? $idBc : null);
        });
    }

    public function voir($id = null)
    {
        return $this->executer(function () use ($id) {
            return (new ReceptionService())->obtenirLivraison((int) $id);
        });
    }

    public function creer()
    {
        return $this->executer(function () {
            $json = $this->request->getJSON(true) ?? [];

            $idBc = (int) ($json['id_bc'] ?? 0);
            if ($idBc <= 0) {
                throw new RegleMetierException('BC_REQUIS', 'L\'identifiant du bon de commande est obligatoire.');
            }

            $utilisateur = (new AuthService())->utilisateurCourant();

            $idBl = (new ReceptionService())->saisirLivraison(
                $idBc,
                (string) ($json['reference_fournisseur'] ?? ''),
                (string) ($json['date_livraison'] ?? ''),
                is_array($json['lignes'] ?? null) ? $json['lignes'] : [],
                (int) $utilisateur['id_utilisateur']
            );

            return ['id_bl' => $idBl];
        }, 201);
    }
}