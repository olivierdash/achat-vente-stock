<?php

declare(strict_types=1);

namespace App\Controllers\Api\V1\Stock;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Socle\AuthService;
use App\Domain\Stock\ReclamationService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\HTTP\ResponseInterface;

class ReclamationController extends BaseApiController
{
    public function index(): ResponseInterface
    {
        return $this->executer(fn (): array => (new ReclamationService())->lister());
    }

    public function creer(): ResponseInterface
    {
        return $this->executer(function (): array {
            $json = $this->request->getJSON(true) ?? [];
            $idBcLigne = $json['id_bc_ligne'] ?? null;
            $type = $json['type'] ?? null;
            $commentaire = $json['commentaire'] ?? null;
            $quantite = $json['quantite'] ?? null;

            if (
                (! is_int($idBcLigne) && (! is_string($idBcLigne) || ! ctype_digit($idBcLigne)))
                || (int) $idBcLigne < 1
            ) {
                throw new RegleMetierException('RECLAMATION_INVALIDE', 'L’identifiant de la ligne de commande est invalide.');
            }
            if (! is_string($type)) {
                throw new RegleMetierException('TYPE_RECLAMATION_INVALIDE', 'Le type de réclamation est invalide.');
            }
            if (! is_string($commentaire)) {
                throw new RegleMetierException('COMMENTAIRE_REQUIS', 'Le commentaire de réclamation est obligatoire.');
            }
            if ($quantite !== null && ! is_string($quantite)) {
                throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité concernée doit être transmise sous forme de texte.');
            }

            $idReclamation = (new ReclamationService())->creer(
                (int) $idBcLigne,
                $type,
                $commentaire,
                $quantite,
                $this->idUtilisateur(),
            );

            return ['id_reclamation' => $idReclamation];
        }, 201);
    }

    public function changerStatut($id = null): ResponseInterface
    {
        return $this->executer(function () use ($id): array {
            $json = $this->request->getJSON(true) ?? [];
            $statut = $json['statut'] ?? null;
            $resolution = $json['resolution'] ?? null;

            if (! is_string($statut)) {
                throw new RegleMetierException('STATUT_RECLAMATION_INVALIDE', 'Le statut de réclamation est invalide.');
            }
            if ($resolution !== null && ! is_string($resolution)) {
                throw new RegleMetierException('RESOLUTION_INVALIDE', 'La résolution doit être une chaîne de caractères.');
            }

            (new ReclamationService())->changerStatut(
                (int) $id,
                $statut,
                $resolution,
                $this->idUtilisateur(),
            );

            return ['id_reclamation' => (int) $id, 'statut' => $statut];
        });
    }

    private function idUtilisateur(): int
    {
        return (int) ((new AuthService())->utilisateurCourant()['id_utilisateur'] ?? 0);
    }
}
