<?php

namespace App\Domain\Socle;

use App\Domain\Stock\StockService;
use App\Exceptions\RegleMetierException;
use App\Models\Socle\CategorieDepartementModel;
use App\Models\Socle\CategorieProduitModel;
use App\Models\Socle\ProduitModel;

/**
 * Catalogue produit exposé au front de demande d'achat.
 *
 * Le filtrage par département reprend la règle « un département ne demande
 * que les catégories qui lui sont autorisées » (table categorie_departement).
 */
class ProduitService
{
    private ProduitModel $produits;

    private CategorieProduitModel $categories;

    private CategorieDepartementModel $categoriesDepartements;

    private StockService $stock;

    public function __construct(
        ?ProduitModel $produits = null,
        ?CategorieProduitModel $categories = null,
        ?CategorieDepartementModel $categoriesDepartements = null,
        ?StockService $stock = null
    ) {
        $this->produits               = $produits ?? new ProduitModel();
        $this->categories             = $categories ?? new CategorieProduitModel();
        $this->categoriesDepartements = $categoriesDepartements ?? new CategorieDepartementModel();
        $this->stock                  = $stock ?? new StockService();
    }

    /**
     * Retourne les produits actifs, éventuellement limités à un département.
     *
     * @return list<array<string, mixed>>
     */
    public function lister(?int $idDepartement = null): array
    {
        if ($idDepartement !== null && $idDepartement <= 0) {
            throw new RegleMetierException('DEPARTEMENT_INVALIDE', 'Le département est invalide.');
        }

        $nomsCategories = $this->nomsCategories();
        $requete        = $this->produits->where('actif', 1);

        if ($idDepartement !== null) {
            $idCategories = $this->idCategoriesAutorisees($idDepartement);

            if ($idCategories === []) {
                return [];
            }

            $requete = $requete->whereIn('id_categorie', $idCategories);
        }

        $produits = $requete->orderBy('nom', 'ASC')->findAll();

        return array_map(
            function (array $produit) use ($nomsCategories): array {
                $idProduit = (int) $produit['id_produit'];
                $idCategorie = (int) $produit['id_categorie'];
                $compteurs   = $this->stock->lire($idProduit);

                return [
                    'id_produit'       => $idProduit,
                    'code'             => (string) $produit['code'],
                    'nom'              => (string) $produit['nom'],
                    'unite'            => (string) $produit['unite'],
                    'id_categorie'     => $idCategorie,
                    'categorie'        => $nomsCategories[$idCategorie] ?? '',
                    'surplus_autorise' => (bool) (int) $produit['surplus_autorise'],
                    'perissable'       => (bool) (int) $produit['perissable'],
                    'stock'            => [
                        'disponible'  => $compteurs['disponible'],
                        'reserve'     => $compteurs['reserve'],
                        'en_route'    => $compteurs['en_route'],
                        'quarantaine' => $compteurs['quarantaine'],
                        'a_retourner' => $compteurs['a_retourner'],
                        'utilisable'  => $compteurs['utilisable'],
                    ],
                ];
            },
            $produits
        );
    }

    /**
     * @return array<int, string>
     */
    private function nomsCategories(): array
    {
        $categories = [];

        foreach ($this->categories->findAll() as $categorie) {
            $categories[(int) $categorie['id_categorie']] = (string) $categorie['nom'];
        }

        return $categories;
    }

    /**
     * @return list<int>
     */
    private function idCategoriesAutorisees(int $idDepartement): array
    {
        $lignes = $this->categoriesDepartements
            ->where('id_departement', $idDepartement)
            ->findAll();

        $idCategories = array_map(
            static fn (array $ligne): int => (int) $ligne['id_categorie'],
            $lignes
        );

        return array_values(array_unique($idCategories));
    }
}
