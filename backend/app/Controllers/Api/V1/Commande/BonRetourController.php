<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Commande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Commande\RetourService;
use App\Domain\Socle\AuthService;

class BonRetourController extends BaseApiController
{
    public function index()
    {
        return $this->executer(function () {
            $statut = $this->request->getGet('statut');

            return (new RetourService())->lister($statut ?: null);
        });
    }

    public function voir($id = null)
    {
        return $this->executer(function () use ($id) {
            return (new RetourService())->obtenir((int) $id);
        });
    }

    public function accepter($id = null)
    {
        return $this->executer(function () use ($id) {
            $json = $this->request->getJSON(true) ?? [];

            (new RetourService())->accepterRetour(
                (int) $id,
                (string) ($json['date_enlevement_prevue'] ?? ''),
                $this->idUtilisateur()
            );

            return ['id_retour' => (int) $id, 'statut' => 'ACCEPTE'];
        });
    }

    public function confirmerEnlevement($id = null)
    {
        return $this->executer(function () use ($id) {
            (new RetourService())->confirmerEnlevement((int) $id, $this->idUtilisateur());

            return ['id_retour' => (int) $id, 'statut' => 'CLOTURE'];
        });
    }

    public function garder($id = null)
    {
        return $this->executer(function () use ($id) {
            (new RetourService())->garderSurplus((int) $id, $this->idUtilisateur());

            return ['id_retour' => (int) $id, 'statut' => 'REFUSE'];
        });
    }

    public function decider($id = null)
    {
        return $this->executer(function () use ($id) {
            $json = $this->request->getJSON(true) ?? [];

            (new RetourService())->deciderRetourEnRetard(
                (int) $id,
                (string) ($json['decision'] ?? ''),
                isset($json['commentaire']) ? (string) $json['commentaire'] : null,
                isset($json['nouvelle_date']) ? (string) $json['nouvelle_date'] : null,
                $this->idUtilisateur()
            );

            return ['id_retour' => (int) $id];
        });
    }

    private function idUtilisateur(): int
    {
        $utilisateur = (new AuthService())->utilisateurCourant();

        return (int) ($utilisateur['id_utilisateur'] ?? 0);
    }
}