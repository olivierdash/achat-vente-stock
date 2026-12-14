<?php

namespace App\Controllers\Api\V1\Facturation;

// Modification de l'héritage pour respecter l'architecture globale
use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Facturation\FactureService;
use App\Models\Facturation\FactureLigneModel;
use App\Models\Facturation\FactureModel;
use CodeIgniter\Exceptions\PageNotFoundException;
use Config\Database;
use DomainException;

class FactureController extends BaseApiController
{
    protected FactureService $factureService;
    protected FactureModel $factureModel;
    protected FactureLigneModel $factureLigneModel;

    public function __construct()
    {
        $this->factureService = new FactureService();
        $this->factureModel = model(FactureModel::class);
        $this->factureLigneModel = model(FactureLigneModel::class);
    }

    public function index()
    {
        $filtres = [];
        foreach (['statut', 'id_fournisseur', 'id_bc'] as $champ) {
            $valeur = $this->request->getGet($champ);
            if ($valeur !== null && $valeur !== '') {
                $filtres[$champ] = $valeur;
            }
        }

        $limite = max(1, min(100, (int) ($this->request->getGet('limite') ?? 20)));
        $decalage = max(0, (int) ($this->request->getGet('decalage') ?? 0));

        // Format conforme Succès : { "ok": true, "data": ... }
        return $this->respond([
            'ok'         => true,
            'data'       => $this->factureModel->liste($filtres, $limite, $decalage),
            'pagination' => [
                'limite'   => $limite,
                'decalage' => $decalage,
                'total'    => $this->factureModel->compter($filtres),
            ],
        ]);
    }

    public function creer()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'INVALID_JSON', 'message' => 'Le corps de la requête doit être un objet JSON.']
            ], 400);
        }

        $idUtilisateur = $this->idUtilisateurTest();
        if ($idUtilisateur === null) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'NO_TEST_USER', 'message' => 'Aucun utilisateur disponible pour enregistrer la facture de test.']
            ], 503);
        }

        try {
            $idFacture = $this->factureService->saisir(
                (int) ($payload['id_bc'] ?? 0),
                (string) ($payload['reference_fournisseur'] ?? ''),
                (string) ($payload['date_facture'] ?? ''),
                is_array($payload['lignes'] ?? null) ? $payload['lignes'] : [],
                $idUtilisateur
            );

            return $this->respond([
                'ok' => true,
                'data' => [
                    'id_facture' => $idFacture,
                    'message'    => 'Facture enregistrée et rapprochée.',
                ]
            ], 201);
        } catch (DomainException $exception) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'REGLE_METIER_VIOLATION', 'message' => $exception->getMessage()]
            ], 422); // Statut 422 requis pour les refus de règles métier
        }
    }

    public function voir(int $id)
    {
        $facture = $this->factureModel->avecSolde($id);
        if ($facture === null) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'NOT_FOUND', 'message' => 'Facture introuvable.']
            ], 404);
        }

        // Utilisation de la méthode exacte fournie dans votre modèle : lignesDetaillees
        $facture['lignes'] = $this->factureLigneModel->lignesDetaillees($id);

        return $this->respond([
            'ok'   => true,
            'data' => $facture
        ]);
    }

    public function annuler(int $id)
    {
        $idUtilisateur = $this->idUtilisateurTest();
        if ($idUtilisateur === null) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'NO_TEST_USER', 'message' => 'Aucun utilisateur disponible pour enregistrer la facture de test.']
            ], 503);
        }

        try {
            $this->factureService->annuler($id, $idUtilisateur);
        } catch (PageNotFoundException $exception) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'NOT_FOUND', 'message' => $exception->getMessage()]
            ], 404);
        } catch (DomainException $exception) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'REGLE_METIER_VIOLATION', 'message' => $exception->getMessage()]
            ], 422);
        }

        return $this->respond([
            'ok'   => true,
            'data' => ['message' => 'Facture annulée.']
        ]);
    }

    private function idUtilisateurTest(): ?int
    {
        $utilisateur = Database::connect()->table('utilisateur u')
            ->select('u.id_utilisateur')
            ->orderBy('u.id_utilisateur', 'ASC')
            ->get(1)
            ->getRowArray();

        return $utilisateur ? (int) $utilisateur['id_utilisateur'] : null;
    }
}
