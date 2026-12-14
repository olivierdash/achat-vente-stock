<?php

namespace App\Controllers\Api\V1\Facturation;

// Modification de l'héritage pour respecter l'architecture globale
use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Facturation\FactureService;
use App\Domain\Socle\AuthService;
use App\Exceptions\RegleMetierException;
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

    public function lignesFacturables()
    {
        $idBc = (int) $this->request->getGet('id_bc');
        if ($idBc < 1) {
            return $this->respond([
                'ok' => false,
                'erreur' => ['code' => 'BC_REQUIS', 'message' => 'L’identifiant du bon de commande est obligatoire.'],
            ], 422);
        }

        $lignes = Database::connect()->query(
            "SELECT br.id_br, v.id_br_ligne, p.nom AS produit_nom, p.unite,
                    bcl.prix_unitaire AS prix_bc,
                    GREATEST(v.quantite_facturable - COALESCE(facturation.quantite_facturee, 0), 0)
                        AS quantite_facturable
               FROM v_br_ligne_facturable v
               JOIN bon_reception_ligne brl ON brl.id_br_ligne = v.id_br_ligne
               JOIN bon_reception br ON br.id_br = brl.id_br
               JOIN bon_livraison bl ON bl.id_bl = br.id_bl
               JOIN bon_commande bc ON bc.id_bc = bl.id_bc
               JOIN bon_commande_ligne bcl ON bcl.id_bc_ligne = v.id_bc_ligne
               JOIN produit p ON p.id_produit = bcl.id_produit
               LEFT JOIN (
                    SELECT fl.id_br_ligne, SUM(fl.quantite_facturee) AS quantite_facturee
                      FROM facture_ligne fl
                      JOIN facture f ON f.id_facture = fl.id_facture
                     WHERE f.statut IN ('VALIDEE', 'PARTIELLEMENT_PAYEE', 'PAYEE')
                     GROUP BY fl.id_br_ligne
               ) facturation ON facturation.id_br_ligne = v.id_br_ligne
              WHERE bc.id_bc = ?
                AND v.quantite_facturable > COALESCE(facturation.quantite_facturee, 0)
              ORDER BY br.id_br, v.id_br_ligne",
            [$idBc]
        )->getResultArray();

        return $this->respond(['ok' => true, 'data' => $lignes]);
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

        try {
            $idFacture = $this->factureService->saisir(
                (int) ($payload['id_bc'] ?? 0),
                (string) ($payload['reference_fournisseur'] ?? ''),
                (string) ($payload['date_facture'] ?? ''),
                is_array($payload['lignes'] ?? null) ? $payload['lignes'] : [],
                $this->idUtilisateur()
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
        try {
            $this->factureService->annuler($id, $this->idUtilisateur());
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

    private function idUtilisateur(): int
    {
        $utilisateur = (new AuthService())->utilisateurCourant();
        $idUtilisateur = (int) ($utilisateur['id_utilisateur'] ?? 0);

        if ($idUtilisateur < 1) {
            throw new RegleMetierException('NON_AUTORISE', 'Connexion requise.', 401);
        }

        return $idUtilisateur;
    }
}
