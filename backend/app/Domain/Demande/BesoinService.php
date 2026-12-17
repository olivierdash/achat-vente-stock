<?php

namespace App\Domain\Demande;

use App\Domain\Socle\Decimal;
use App\Domain\Stock\StockService;
use App\Exceptions\RegleMetierException;

/**
 * Calcul de la quantité réellement à acheter.
 */
class BesoinService
{
    private StockService $stock;

    public function __construct(?StockService $stock = null)
    {
        $this->stock = $stock ?? new StockService();
    }

    /**
     * Quantité à acheter = besoin - stock utilisable.
     *
     * Décision métier figée ici : « en route » ne couvre pas le besoin,
     * car la marchandise n'est pas encore reçue.
     */
    public function calculerQuantiteAAcheter(int $idProduit, string $quantiteBesoin): string
    {
        $besoin = Decimal::normaliser($quantiteBesoin);

        if (! Decimal::estPositif($besoin)) {
            throw new RegleMetierException(
                'QUANTITE_BESOIN_INVALIDE',
                'La quantité demandée doit être supérieure à 0.'
            );
        }

        $stock = $this->stock->lire($idProduit);

        $utilisable = Decimal::maxZero(Decimal::soustraire($stock['disponible'], $stock['reserve']));
        $aAcheter   = Decimal::maxZero(Decimal::soustraire($besoin, $utilisable));

        return $aAcheter;
    }
}
