<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;

/**
 * Opérations décimales exactes, sans float.
 *
 * Le projet prévoit BCMath (docs/ARCHITECTURE.md). Lorsque l'extension
 * n'est pas chargée sur l'environnement d'exécution, on retombe sur une
 * arithmétique en entiers mis à l'échelle, exacte pour les précisions
 * utilisées par le schéma (DECIMAL(12,3) et DECIMAL(15,2)).
 */
final class Decimal
{
    private const ECHELLE_QUANTITE = 3;

    private const CHIFFRES_ENTIERS_MAX = 15;

    public static function normaliser(string|int $valeur, int $echelle = self::ECHELLE_QUANTITE): string
    {
        return self::formater(self::versEntier($valeur, $echelle), $echelle);
    }

    public static function comparer(string|int $gauche, string|int $droite, int $echelle = self::ECHELLE_QUANTITE): int
    {
        return self::versEntier($gauche, $echelle) <=> self::versEntier($droite, $echelle);
    }

    public static function ajouter(string|int $gauche, string|int $droite, int $echelle = self::ECHELLE_QUANTITE): string
    {
        return self::formater(
            self::versEntier($gauche, $echelle) + self::versEntier($droite, $echelle),
            $echelle
        );
    }

    public static function soustraire(string|int $gauche, string|int $droite, int $echelle = self::ECHELLE_QUANTITE): string
    {
        return self::formater(
            self::versEntier($gauche, $echelle) - self::versEntier($droite, $echelle),
            $echelle
        );
    }

    public static function maxZero(string|int $valeur, int $echelle = self::ECHELLE_QUANTITE): string
    {
        $scaled = self::versEntier($valeur, $echelle);

        return self::formater(max(0, $scaled), $echelle);
    }

    public static function estPositif(string|int $valeur, int $echelle = self::ECHELLE_QUANTITE): bool
    {
        return self::versEntier($valeur, $echelle) > 0;
    }

    private static function versEntier(string|int $valeur, int $echelle): int
    {
        if ($echelle < 0) {
            throw new RegleMetierException('ECHELLE_INVALIDE', 'Échelle décimale invalide.');
        }

        $valeur = trim((string) $valeur);

        if (! preg_match('/^([+-]?)(\d+)(?:\.(\d+))?$/', $valeur, $parties)) {
            throw new RegleMetierException('NOMBRE_INVALIDE', 'La valeur "' . $valeur . '" n\'est pas un nombre valide.');
        }

        $signe    = $parties[1] === '-' ? -1 : 1;
        $entier   = ltrim($parties[2], '0');
        $entier   = $entier === '' ? '0' : $entier;
        $decimal  = $parties[3] ?? '';

        if (strlen($entier) > self::CHIFFRES_ENTIERS_MAX) {
            throw new RegleMetierException('NOMBRE_TROP_GRAND', 'La valeur "' . $valeur . '" dépasse la précision autorisée.');
        }

        if (strlen($decimal) > $echelle) {
            $supplement = substr($decimal, $echelle);

            if (trim($supplement, '0') !== '') {
                throw new RegleMetierException(
                    'NOMBRE_TROP_PRECIS',
                    'La valeur "' . $valeur . '" dépasse la précision maximale de ' . $echelle . ' décimales.'
                );
            }
        }

        $decimal = substr(str_pad($decimal, $echelle, '0'), 0, $echelle);
        $scaled  = (int) ($entier . $decimal);

        return $signe * $scaled;
    }

    private static function formater(int $scaled, int $echelle): string
    {
        $signe = $scaled < 0 ? '-' : '';
        $absolu = $scaled < 0 ? -$scaled : $scaled;

        if ($echelle === 0) {
            return $signe . $absolu;
        }

        $facteur   = 10 ** $echelle;
        $entier    = intdiv($absolu, $facteur);
        $decimal   = $absolu % $facteur;

        return $signe . $entier . '.' . str_pad((string) $decimal, $echelle, '0', STR_PAD_LEFT);
    }
}
