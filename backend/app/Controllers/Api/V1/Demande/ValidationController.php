<?php

namespace App\Controllers\Api\V1\Demande;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Demande\DemandeAchatService;
use App\Domain\Demande\ValidationService;
use App\Exceptions\RegleMetierException;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * Endpoints de validation d'une demande d'achat.
 *
 * Tant que l'authentification n'est pas branchée, l'identité du validateur est
 * transmise dans le corps (`id_utilisateur`) ou via l'en-tête
 * `X-Utilisateur-Id`. Elle sera remplacée par l'utilisateur du jeton.
 */
class ValidationController extends BaseApiController
{
    private ValidationService $validation;

    private DemandeAchatService $demandes;

    public function __construct()
    {
        $this->validation = new ValidationService();
        $this->demandes   = new DemandeAchatService();
    }

    /**
     * GET /api/v1/validations/a-traiter?id_utilisateur=4
     */
    public function aTraiter(): ResponseInterface
    {
        return $this->executer(function (): array {
            $idValidateur = $this->idUtilisateur($this->request->getGet('id_utilisateur'));

            return $this->validation->listerAValider($idValidateur);
        });
    }

    /**
     * POST /api/v1/validations/{idEtape}/decision
     *
     * Corps : { "id_utilisateur": 4, "decision": "VALIDEE|REFUSEE", "commentaire": "..." }
     */
    public function decider(mixed $id = null): ResponseInterface
    {
        return $this->executer(function () use ($id): array {
            $donnees     = $this->donneesRequete();
            $idEtape     = $this->entier($id, 'id');
            $idValidateur = $this->idUtilisateur($donnees['id_utilisateur'] ?? null);
            $decision    = $donnees['decision'] ?? null;

            $this->validation->deciderEtape(
                $idEtape,
                $idValidateur,
                is_string($decision) ? $decision : '',
                $donnees['commentaire'] ?? null
            );

            // Retourne la demande liée à l'étape.
            $etape = (new \App\Models\Demande\EtapeValidationModel())->find($idEtape);
            $idDemande = is_array($etape) ? (int) $etape['id_demande_achat'] : 0;

            return $idDemande > 0 ? $this->demandes->detail($idDemande) : ['id_etape' => $idEtape];
        });
    }

    /**
     * POST /api/v1/demandes-achat/{id}/valider
     */
    public function valider(mixed $id = null): ResponseInterface
    {
        return $this->appliquerDecision($id, 'VALIDEE');
    }

    /**
     * POST /api/v1/demandes-achat/{id}/rejeter
     */
    public function rejeter(mixed $id = null): ResponseInterface
    {
        return $this->appliquerDecision($id, 'REFUSEE');
    }

    private function appliquerDecision(mixed $id, ?string $decisionForcee = null): ResponseInterface
    {
        return $this->executer(function () use ($id, $decisionForcee): array {
            $donnees   = $this->donneesRequete();
            $idDemande = $this->entier($id, 'id');

            $idValidateur = $this->idUtilisateur(
                $donnees['id_utilisateur'] ?? null
            );

            $decision = $decisionForcee ?? ($donnees['decision'] ?? null);

            $this->validation->decider(
                $idDemande,
                $idValidateur,
                $decision,
                $donnees['commentaire'] ?? null
            );

            return $this->demandes->detail($idDemande);
        });
    }

    private function idUtilisateur(mixed $valeur): int
    {
        if ($valeur === null || $valeur === '') {
            $valeur = $this->request->getHeaderLine('X-Utilisateur-Id');
        }

        if ($valeur === null || $valeur === '') {
            throw new RegleMetierException(
                'UTILISATEUR_NON_FOURNI',
                'L\'identifiant du validateur est obligatoire.'
            );
        }

        return $this->entier($valeur, 'id_utilisateur');
    }
}
