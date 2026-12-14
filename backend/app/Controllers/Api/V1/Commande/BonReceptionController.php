<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Commande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Commande\ReceptionService;
use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;

class BonReceptionController extends BaseApiController
{
    public function voir($id = null)
    {
        return $this->executer(function () use ($id) {
            return (new ReceptionService())->obtenirReception((int) $id);
        });
    }

    public function creer()
    {
        return $this->executer(function () {
            $json = $this->request->getJSON(true) ?? [];

            $idBl = (int) ($json['id_bl'] ?? 0);
            if ($idBl <= 0) {
                throw new RegleMetierException('BL_REQUIS', 'L\'identifiant du bon de livraison est obligatoire.');
            }

            $idBr = (new ReceptionService())->saisirBrouillon(
                $idBl,
                is_array($json['lignes'] ?? null) ? $json['lignes'] : [],
                $this->idUtilisateur()
            );

            return ['id_br' => $idBr];
        }, 201);
    }

    public function valider($id = null)
    {
        return $this->executer(function () use ($id) {
            (new ReceptionService())->validerReception((int) $id, $this->idUtilisateur());

            return ['id_br' => (int) $id, 'statut' => 'VALIDE'];
        });
    }

    private function idUtilisateur(): int
    {
        $utilisateur = (new AuthService())->utilisateurCourant();

        return (int) ($utilisateur['id_utilisateur'] ?? 0);
    }
}