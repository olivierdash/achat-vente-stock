<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\ProduitModel;

class ToleranceService
{
    private ProduitModel $produits;

    public function __construct(?ProduitModel $produits = null)
    {
        helper('montant');
        $this->produits = $produits ?? new ProduitModel();
    }

    /**
     * Retourne la quantité maximale acceptable pour une ligne de commande.
     *
     * Cette méthode centralise l'unique règle de tolérance de surplus.
     */
    public function maxAccepte(int $idProduit, string $commande): string
    {
        if (! preg_match('/^\d+(?:\.\d{1,3})?$/', $commande) || montant_cmp($commande, '0') <= 0) {
            throw new RegleMetierException('QUANTITE_INVALIDE', 'La quantité commandée doit être strictement positive.');
        }

        $produit = $this->produits->find($idProduit);
        if ($produit === null || ! (bool) ($produit['actif'] ?? false)) {
            throw new RegleMetierException('PRODUIT_INTROUVABLE', 'Produit introuvable.', 404);
        }

        if (! (bool) $produit['surplus_autorise']) {
            return montant_add($commande, '0');
        }

        $tolerance = (string) ($produit['tolerance_pct'] ?? '0');
        $facteur   = montant_add('1', montant_div($tolerance, '100'));

        return montant_mul($commande, $facteur);
    }
}
