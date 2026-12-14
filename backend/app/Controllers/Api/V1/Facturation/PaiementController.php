<?php

namespace App\Controllers\Api\V1\Facturation;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Facturation\PaiementService;
use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;
use App\Models\Facturation\FactureModel;
use App\Models\Facturation\PaiementModel;
use DomainException;
use Exception;
use RuntimeException;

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
        if (!is_array($payload)) {
            return $this->erreur(
                'INVALID_JSON',
                'Le corps de la requête doit être un objet JSON.',
                400
            );
        }

        $utilisateur = (new AuthService())->utilisateurCourant();
        $idUtilisateur = (int) ($utilisateur['id_utilisateur'] ?? 0);
        if ($idUtilisateur < 1) {
            return $this->erreur('UNAUTHORIZED', 'Token manquant ou expiré.', 401);
        }

        $reference = $payload['reference'] ?? null;
        if ($reference !== null && !is_scalar($reference)) {
            return $this->erreur('REFERENCE_INVALIDE', 'La référence du paiement est invalide.');
        }

        try {
            $this->paiementService->payerFacture(
                $idFacture,
                (string)($payload['montant'] ?? '0.00'),
                (string)($payload['mode'] ?? ''),
                $reference === null ? null : (string) $reference,
                $idUtilisateur
            );

            return $this->ok(['message' => 'Le paiement a bien été enregistré et comptabilisé.'], 201);
        } catch (DomainException $e) {
            return $this->erreur('REGLE_METIER_VIOLATION', $e->getMessage());
        } catch (RegleMetierException $e) {
            return $this->erreur($e->codeErreur(), $e->getMessage(), $e->statutHttp());
        } catch (RuntimeException $e) {
            return $this->erreur('ERREUR_INTERNE', $e->getMessage(), 500);
        } catch (Exception $e) {
            return $this->erreur('REGLE_METIER_VIOLATION', $e->getMessage());
        }
    }

    /**
     * GET /api/v1/factures/{id}/paiements
     */
    public function index(int $idFacture)
    {
        if (model(FactureModel::class)->find($idFacture) === null) {
            return $this->erreur('FACTURE_INTROUVABLE', 'Facture introuvable.', 404);
        }

        // Utilise la méthode native de PaiementModel pour récupérer l'historique chronologique
        $historique = $this->paiementModel->deLaFacture($idFacture);

        return $this->ok($historique);
    }
}
