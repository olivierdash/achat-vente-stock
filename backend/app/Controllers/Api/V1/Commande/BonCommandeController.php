<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Commande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Commande\BonCommandeService;
use App\Domain\Socle\AuthService;

class BonCommandeController extends BaseApiController
{
    private BonCommandeService $service;

    public function __construct()
    {
        $this->service = new BonCommandeService();
    }

    public function index()
    {
        return $this->executer(fn (): array => $this->service->lister());
    }

    public function creer()
    {
        $donnees = $this->request->getJSON(true);
        if (! is_array($donnees) || (int) ($donnees['id_demande_achat'] ?? 0) <= 0) {
            return $this->erreur('DONNEES_INVALIDES', 'L’identifiant de la demande est obligatoire.');
        }
        $utilisateur = (new AuthService())->utilisateurCourant();
        if ($utilisateur === null) {
            return $this->erreur('JETON_ABSENT', 'Connexion requise.', 401);
        }

        return $this->executer(fn (): array => [
            'id_bc' => $this->service->creerDepuisDemande((int) $donnees['id_demande_achat'], (int) $utilisateur['id_utilisateur']),
        ], 201);
    }

    public function voir(int $id)
    {
        return $this->executer(fn (): array => $this->service->detail($id));
    }
}
