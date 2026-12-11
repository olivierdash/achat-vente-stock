<?php

declare(strict_types=1);

namespace App\Domain\Commande;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\ProduitModel;

/**
 * Règle UNIQUE de tolérance de surplus du projet.
 * Utilisée par ReceptionService (Aristide) et QuarantaineService (Mino).
 */
class ToleranceService
{
    private ProduitModel $produitModel;

    public function __construct(?ProduitModel $produitModel = null)
    {
        $this->produitModel = $produitModel ?? new ProduitModel();
    }

    /**
     * Quantité maximale acceptable pour une ligne commandée.
     *
     * - surplus non autorisé : la quantité commandée ;
     * - surplus autorisé     : commande x (1 + tolérance / 100).
     *
     * @return string quantité avec 3 décimales (ex. "12.000")
     */
    public function maxAccepte(int $idProduit, string $commande): string
    {
        if (! is_numeric($commande) || bccomp($commande, '0', 3) < 0) {
            throw new RegleMetierException(
                'QUANTITE_INVALIDE',
                'La quantité commandée doit être un nombre positif ou nul.'
            );
        }

        $produit = $this->produitModel->find($idProduit);

        if ($produit === null || (array) $produit === []) {
            throw new RegleMetierException('PRODUIT_INTROUVABLE', 'Produit introuvable.');
        }

        $produit = (array) $produit;

        if (isset($produit['actif']) && ! (bool) (int) $produit['actif']) {
            throw new RegleMetierException('PRODUIT_INTROUVABLE', 'Ce produit est inactif.');
        }

        $surplusAutorise = (bool) (int) ($produit['surplus_autorise'] ?? 0);

        if (! $surplusAutorise) {
            return bcadd($commande, '0', 3);
        }

        $tolerance = (string) ($produit['tolerance_pct'] ?? '0');

        // commande x (100 + tolérance) / 100, en gardant 6 décimales avant la division finale
        $facteur = bcadd('100', $tolerance, 4);
        $produitBrut = bcmul($commande, $facteur, 6);

        return bcdiv($produitBrut, '100', 3);
    }
}