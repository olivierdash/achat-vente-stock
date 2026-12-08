<?php

namespace App\Controllers\Api\V1\Facturation;

use App\Controllers\BaseController;
use App\Domain\Facturation\FactureService;
use App\Models\Facturation\FactureLigneModel;
use App\Models\Facturation\FactureModel;
use CodeIgniter\API\ResponseTrait;
use CodeIgniter\Exceptions\PageNotFoundException;
use DomainException;

class FactureController extends BaseController
{
    use ResponseTrait;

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

        return $this->respond($this->factureModel->liste($filtres, $limite, $decalage));
    }

    public function creer()
    {
        $payload = $this->request->getJSON(true);
        if (!is_array($payload)) {
            return $this->fail('Le corps de la requête doit être un objet JSON.', 400);
        }

        $idUtilisateur = $this->idUtilisateurConnecte();
        if ($idUtilisateur === null) {
            return $this->failUnauthorized('Utilisateur non authentifié.');
        }

        try {
            $idFacture = $this->factureService->saisir(
                (int) ($payload['id_bc'] ?? 0),
                (string) ($payload['reference_fournisseur'] ?? ''),
                (string) ($payload['date_facture'] ?? ''),
                is_array($payload['lignes'] ?? null) ? $payload['lignes'] : [],
                $idUtilisateur
            );

            return $this->respondCreated([
                'id_facture' => $idFacture,
                'message'    => 'Facture enregistrée et rapprochée.',
            ]);
        } catch (DomainException $exception) {
            return $this->fail($exception->getMessage(), 400);
        }
    }

    public function voir(int $id)
    {
        $facture = $this->factureModel->avecSolde($id);
        if ($facture === null) {
            return $this->failNotFound('Facture introuvable.');
        }

        $facture['lignes'] = $this->factureLigneModel->lignesPourFacture($id);

        return $this->respond($facture);
    }

    public function annuler(int $id)
    {
        $idUtilisateur = $this->idUtilisateurConnecte();
        if ($idUtilisateur === null) {
            return $this->failUnauthorized('Utilisateur non authentifié.');
        }

        try {
            $this->factureService->annuler($id, $idUtilisateur);
        } catch (PageNotFoundException $exception) {
            return $this->failNotFound($exception->getMessage());
        } catch (DomainException $exception) {
            return $this->fail($exception->getMessage(), 400);
        }

        return $this->respond(['message' => 'Facture annulée.']);
    }

    private function idUtilisateurConnecte(): ?int
    {
        $idUtilisateur = session()->get('id_utilisateur');

        return is_numeric($idUtilisateur) && (int) $idUtilisateur > 0
            ? (int) $idUtilisateur
            : null;
    }
}
