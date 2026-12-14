<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Commande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Commande\BonCommandeService;
use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;

class BonCommandeController extends BaseApiController
{
    public function index()
    {
        return $this->executer(function () {
            $statut = $this->request->getGet('statut');

            return (new BonCommandeService())->lister($statut ?: null);
        });
    }

    public function voir($id = null)
    {
        return $this->executer(function () use ($id) {
            return (new BonCommandeService())->obtenir((int) $id);
        });
    }

    public function creer()
    {
        return $this->executer(function () {
            $json      = $this->request->getJSON(true) ?? [];
            $idDemande = (int) ($json['id_demande_achat'] ?? 0);

            if ($idDemande <= 0) {
                throw new RegleMetierException(
                    'DEMANDE_REQUISE',
                    'L\'identifiant de la demande d\'achat est obligatoire.'
                );
            }

            $utilisateur = (new AuthService())->utilisateurCourant();
            $idBc = (new BonCommandeService())->creerDepuisDemande(
                $idDemande,
                (int) $utilisateur['id_utilisateur']
            );

            return ['id_bc' => $idBc];
        }, 201);
    }
}