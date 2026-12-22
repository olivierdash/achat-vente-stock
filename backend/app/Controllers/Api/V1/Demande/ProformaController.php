<?php

namespace App\Controllers\Api\V1\Demande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Demande\DemandeAchatService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\HTTP\ResponseInterface;

class ProformaController extends BaseApiController
{
    private DemandeAchatService $service;

    public function __construct()
    {
        $this->service = new DemandeAchatService();
    }

    /**
     * GET /api/v1/demandes-achat/{id}/proformas
     */
    public function index(mixed $id = null): ResponseInterface
    {
        return $this->executer(
            fn (): array => $this->service->listerProformas($this->entier($id, 'id'))
        );
    }

    /**
     * POST /api/v1/demandes-achat/{id}/proformas
     */
    public function creer(mixed $id = null): ResponseInterface
    {
        return $this->executer(function () use ($id): array {
            $idDemande      = $this->entier($id, 'id');
            $donnees        = $this->donneesRequete();
            $idFournisseur  = $this->entier($donnees['id_fournisseur'] ?? null, 'id_fournisseur');
            $delaiLivraison = $this->delai($donnees['delai_livraison_jours'] ?? null, 'delai_livraison_jours');
            $delaiPaiement  = $this->delai($donnees['delai_paiement_jours'] ?? null, 'delai_paiement_jours');

            $prixParLigne = $donnees['prix_par_ligne'] ?? null;

            if (! is_array($prixParLigne) || $prixParLigne === []) {
                throw new RegleMetierException(
                    'PRIX_PAR_LIGNE_REQUIS',
                    'Le tableau des prix unitaires « prix_par_ligne » est obligatoire.'
                );
            }

            $idProforma = $this->service->saisirProformas(
                $idDemande,
                $idFournisseur,
                $delaiLivraison,
                $delaiPaiement,
                $prixParLigne
            );

            return $this->service->obtenirProforma($idProforma);
        }, 201);
    }

    /** Un délai en jours peut valoir 0, mais jamais être négatif. */
    private function delai(mixed $valeur, string $champ): int
    {
        if (is_int($valeur)) {
            $delai = $valeur;
        } elseif (is_string($valeur) && preg_match('/^\d+$/', trim($valeur)) === 1) {
            $delai = (int) trim($valeur);
        } else {
            throw new RegleMetierException(
                'CHAMP_INVALIDE',
                'Le champ « ' . $champ . ' » doit être un entier positif ou nul.'
            );
        }

        if ($delai < 0) {
            throw new RegleMetierException(
                'CHAMP_INVALIDE',
                'Le champ « ' . $champ . ' » doit être un entier positif ou nul.'
            );
        }

        return $delai;
    }
}
