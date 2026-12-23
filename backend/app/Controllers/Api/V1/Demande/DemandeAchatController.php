<?php

namespace App\Controllers\Api\V1\Demande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Demande\ComparaisonService;
use App\Domain\Demande\DemandeAchatService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Endpoints du module Demande.
 *
 * Tant que l'authentification n'est pas branchée, le demandeur est transmis
 * dans le corps de la requête (`id_demandeur`) ou via l'en-tête
 * `X-Utilisateur-Id`. Ces deux sources seront remplacées par le jeton.
 */
class DemandeAchatController extends BaseApiController
{
    private DemandeAchatService $service;
    private ComparaisonService $comparaison;

    public function __construct()
    {
        $this->service     = new DemandeAchatService();
        $this->comparaison = new ComparaisonService();
    }

    /**
     * GET /api/v1/demandes-achat?id_demandeur=3
     */
    public function index(): ResponseInterface
    {
        return $this->executer(function (): array {
            $filtre = $this->request->getGet('id_demandeur');

            $idDemandeur = $filtre === null || $filtre === ''
                ? null
                : $this->entier($filtre, 'id_demandeur');

            return $this->service->lister($idDemandeur);
        });
    }

    /**
     * POST /api/v1/demandes-achat
     */
    public function creer(): ResponseInterface
    {
        return $this->executer(function (): array {
            $donnees = $this->donneesRequete();

            $idDemandeur = $this->entier(
                $donnees['id_demandeur'] ?? $this->request->getHeaderLine('X-Utilisateur-Id'),
                'id_demandeur'
            );

            unset($donnees['id_demandeur']);

            $idDemande = $this->service->creer($donnees, $idDemandeur);

            return $this->service->detail($idDemande);
        }, 201);
    }

    /**
     * GET /api/v1/demandes-achat/{id}
     */
    public function show(mixed $id = null): ResponseInterface
    {
        return $this->executer(
            fn (): array => $this->service->detail($this->entier($id, 'id'))
        );
    }

    /**
     * POST /api/v1/demandes-achat/{id}/soumettre
     */
    public function soumettre(mixed $id = null): ResponseInterface
    {
        return $this->executer(function () use ($id): array {
            $idDemande = $this->entier($id, 'id');
            $this->service->soumettre($idDemande);

            return $this->service->detail($idDemande);
        });
    }

    /**
     * GET /api/v1/demandes-achat/{id}/comparaison
     */
    public function comparaison(mixed $id = null): ResponseInterface
    {
        return $this->executer(
            fn (): array => $this->comparaison->comparer($this->entier($id, 'id'))
        );
    }

    /**
     * POST /api/v1/demandes-achat/{id}/choix
     */
    public function choisir(mixed $id = null): ResponseInterface
    {
        return $this->executer(function () use ($id): array {
            $idDemande = $this->entier($id, 'id');
            $donnees   = $this->donneesRequete();

            $idProforma = $donnees['id_proforma_choisi'] ?? null;

            if ($idProforma !== null && ! is_int($idProforma)) {
                if (! is_string($idProforma) || preg_match('/^\d+$/', trim($idProforma)) !== 1) {
                    throw new RegleMetierException(
                        'CHAMP_INVALIDE',
                        'Le champ « id_proforma_choisi » doit être un entier positif.'
                    );
                }

                $idProforma = (int) trim($idProforma);
            }

            $commentaire = $donnees['commentaire_choix'] ?? null;

            if ($commentaire !== null && ! is_string($commentaire)) {
                throw new RegleMetierException(
                    'CHAMP_INVALIDE',
                    'Le champ « commentaire_choix » doit être un texte.'
                );
            }

            return $this->comparaison->enregistrerChoix($idDemande, $idProforma, $commentaire);
        });
    }

    /**
     * POST /api/v1/demandes-achat/{id}/lancer-validation
     */
    public function lancerValidation(mixed $id = null): ResponseInterface
    {
        return $this->executer(function () use ($id): array {
            $idDemande = $this->entier($id, 'id');
            $this->service->lancerValidation($idDemande);

            return $this->service->detail($idDemande);
        });
    }
}
