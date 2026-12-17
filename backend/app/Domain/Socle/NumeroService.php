<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use Closure;

class NumeroService
{
    private BaseConnection $db;
    private Closure $annee;

    /**
     * @param Closure|null $annee fonction (): int qui donne l'année (défaut : année actuelle)
     */
    public function __construct(?BaseConnection $db = null, ?Closure $annee = null)
    {
        $this->db    = $db ?? \Config\Database::connect();
        $this->annee = $annee ?? static fn (): int => (int) date('Y');
    }

    public function suivant(string $type): string
    {
        if (! preg_match('/^[A-Z]{1,10}$/', $type)) {
            throw new RegleMetierException('TYPE_REFERENCE_INVALIDE', 'Le type de référence est invalide.');
        }

        $annee  = ($this->annee)();
        $numero = 0;

        $this->db->transStart();

        $this->db->query(
            'INSERT IGNORE INTO sequence_reference (type_reference, annee, dernier_numero) VALUES (?, ?, 0)',
            [$type, $annee]
        );

        $ligne = $this->db->query(
            'SELECT dernier_numero FROM sequence_reference WHERE type_reference = ? AND annee = ? FOR UPDATE',
            [$type, $annee]
        )->getRowArray();

        $numero = (int) ($ligne['dernier_numero'] ?? 0) + 1;

        $this->db->query(
            'UPDATE sequence_reference SET dernier_numero = ? WHERE type_reference = ? AND annee = ?',
            [$numero, $type, $annee]
        );

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new RegleMetierException('NUMEROTATION_IMPOSSIBLE', "Impossible d'attribuer un numéro.", 500);
        }

        return sprintf('%s-%d-%04d', $type, $annee, $numero);
    }
}
