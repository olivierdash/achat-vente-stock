<?php

namespace App\Controllers\Api\V1\Facturation;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Facturation\PaiementService;
use App\Models\Facturation\PaiementModel;
use DomainException;

class PaiementController extends BaseApiController
{
    protected PaiementService $paiementService;
    protected PaiementModel $paiementModel;

    public function __construct()
    {
        $this->paiementService = new PaiementService();
        $this->paiementModel   = model(PaiementModel::class);
    }

    /**
     * POST /api/v1/factures/{id}/paiements
     */
    public function creer(int $idFacture)
    {
        $payload = $this->request->getJSON(true);
        $idUtilisateur = $this->request->getStage('user_id'); // Identifiant JWT extrait par l'AuthFilter d'Olivier

        if (!$idUtilisateur) {
            return $this->respond(['ok' => false, 'erreur' => ['code' => 'UNAUTHORIZED', 'message' => 'Token manquant ou expiré.']], 401);
        }

        try {
            $this->paiementService->payerFacture(
                $idFacture,
                (string)($payload['montant'] ?? '0.00'),
                (string)($payload['mode'] ?? ''),
                $payload['reference'] ?? null,
                (int)$idUtilisateur
            );

            return $this->respond(['ok' => true, 'data' => ['message' => 'Le paiement a bien été enregistré et comptabilisé.']], 201);
        } catch (DomainException $e) {
            return $this->respond(['ok' => false, 'erreur' => ['code' => 'REGLE_METIER_VIOLATION', 'message' => $e->getmessage()]], 422);
        }
    }

    /**
     * GET /api/v1/factures/{id}/paiements
     */
    public function index(int $idFacture)
    {
        // Utilise la méthode native de PaiementModel pour récupérer l'historique chronologique
        $historique = $this->paiementModel->deLaFacture($idFacture);

        return $this->respond(['ok' => true, 'data' => $historique]);
    }
}
