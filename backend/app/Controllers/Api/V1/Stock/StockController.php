<?php

namespace App\Controllers\Api\V1\Stock;

use App\Controllers\Api\V1\BaseApiController;
use App\Domain\Stock\StockService;
use App\Exceptions\RegleMetierException;
use App\Models\Stock\MouvementStockModel;
use DateTimeImmutable;

class StockController extends BaseApiController
{
    protected StockService $stockService;
    protected MouvementStockModel $mouvementModel;
    protected $produitModel;

    public function __construct()
    {
        $this->stockService   = new StockService();
        $this->mouvementModel = model(MouvementStockModel::class);
        $this->produitModel   = model('App\Models\Socle\ProduitModel');
    }

    public function index()
    {
        return $this->executer(function (): array {
            $produits = $this->produitModel
                ->select('produit.id_produit, produit.code, produit.nom, produit.unite')
                ->join('stock', 'stock.id_produit = produit.id_produit')
                ->orderBy('produit.nom', 'ASC')
                ->findAll();

            foreach ($produits as &$produit) {
                $produit = array_merge(
                    $produit,
                    $this->stockService->lire((int) $produit['id_produit']),
                );
            }
            unset($produit);

            return $produits;
        });
    }

    public function voir(int $idProduit)
    {
        return $this->executer(function () use ($idProduit): array {
            $produit = $this->produitModel
                ->select('produit.id_produit, produit.code, produit.nom, produit.unite')
                ->find($idProduit);

            if ($produit === null) {
                throw new RegleMetierException('PRODUIT_INTROUVABLE', 'Le produit demandé est introuvable.', 404);
            }

            return array_merge($produit, $this->stockService->lire($idProduit));
        });
    }

    public function mouvements()
    {
        return $this->executer(function (): array {
            $idProduit = $this->idProduitFiltre($this->request->getGet('id_produit'));
            $dateDebut = $this->dateFiltre($this->request->getGet('date_debut'));
            $dateFin   = $this->dateFiltre($this->request->getGet('date_fin'));

            if ($dateDebut !== null && $dateFin !== null && $dateDebut > $dateFin) {
                throw new RegleMetierException(
                    'FILTRE_INVALIDE',
                    'La date de début doit être antérieure ou égale à la date de fin.',
                );
            }

            return $this->mouvementModel->lister($idProduit, $dateDebut, $dateFin);
        });
    }

    private function idProduitFiltre(mixed $valeur): ?int
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        if (! is_string($valeur) || ! ctype_digit($valeur) || (int) $valeur < 1) {
            throw new RegleMetierException('FILTRE_INVALIDE', 'L’identifiant du produit doit être un entier positif.');
        }

        return (int) $valeur;
    }

    private function dateFiltre(mixed $valeur): ?string
    {
        if ($valeur === null || $valeur === '') {
            return null;
        }

        if (! is_string($valeur)) {
            throw new RegleMetierException('FILTRE_INVALIDE', 'Les dates doivent être au format AAAA-MM-JJ.');
        }

        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $valeur);

        if ($date === false || $date->format('Y-m-d') !== $valeur) {
            throw new RegleMetierException('FILTRE_INVALIDE', 'Les dates doivent être au format AAAA-MM-JJ.');
        }

        return $valeur;
    }
}
