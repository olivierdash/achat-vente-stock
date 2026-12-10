<?php

use App\Exceptions\RegleMetierException;

// Nombre de chiffres gardés après la virgule
defined('MONTANT_ECHELLE') || define('MONTANT_ECHELLE', 3);

if (! function_exists('montant_add')) {
    function montant_add(string $a, string $b): string
    {
        return bcadd($a, $b, MONTANT_ECHELLE);
    }
}

if (! function_exists('montant_sub')) {
    function montant_sub(string $a, string $b): string
    {
        return bcsub($a, $b, MONTANT_ECHELLE);
    }
}

if (! function_exists('montant_mul')) {
    function montant_mul(string $a, string $b): string
    {
        return bcmul($a, $b, MONTANT_ECHELLE);
    }
}

if (! function_exists('montant_div')) {
    function montant_div(string $a, string $b): string
    {
        if (bccomp($b, '0', MONTANT_ECHELLE) === 0) {
            throw new RegleMetierException('DIVISION_PAR_ZERO', 'Division par zéro impossible.');
        }

        return bcdiv($a, $b, MONTANT_ECHELLE);
    }
}

if (! function_exists('montant_cmp')) {
    function montant_cmp(string $a, string $b): int
    {
        return bccomp($a, $b, MONTANT_ECHELLE);
    }
}

if (! function_exists('montant_ecart_pct')) {
    function montant_ecart_pct(string $prix, string $prixMin): string
    {
        $ecart    = montant_sub($prix, $prixMin);
        $ecart100 = montant_mul($ecart, '100');

        return montant_div($ecart100, $prixMin);
    }
}