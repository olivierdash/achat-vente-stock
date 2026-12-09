<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use CodeIgniter\Database\BaseConnection;
use Config\Database;
use DateTimeImmutable;
use DateTimeZone;

/**
 * Génération des références lisibles : DA-2026-0001, BC-2026-0001, etc.
 */
class NumeroService
{
    /**
     * Tables portant une colonne reference et leur préfixe.
     *
     * @var array<string, string>
     */
    private const TABLES = [
        'DA'     => 'demande_achat',
        'BC'     => 'bon_commande',
        'BR'     => 'bon_reception',
        'RETOUR' => 'bon_retour',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    public function suivant(string $type): string
    {
        $type = strtoupper(trim($type));

        if (! isset(self::TABLES[$type])) {
            throw new RegleMetierException(
                'TYPE_REFERENCE_INCONNU',
                'Aucune numérotation n\'est définie pour le type "' . $type . '".'
            );
        }

        $annee   = (new DateTimeImmutable('now', new DateTimeZone('Indian/Antananarivo')))->format('Y');
        $prefixe = $type . '-' . $annee . '-';
        $verrou  = null;

        if ($this->db->DBDriver === 'MySQLi') {
            $verrou = 'achat_reference_' . $type . '_' . $annee;
            $resultat = $this->db->query('SELECT GET_LOCK(?, 10) AS verrou', [$verrou])->getRowArray();

            if ($resultat === null || (int) $resultat['verrou'] !== 1) {
                throw new RegleMetierException(
                    'VERROU_REFERENCE_INDISPONIBLE',
                    'Impossible d\'obtenir le verrou de numérotation. Veuillez réessayer.',
                    500
                );
            }
        }

        try {
            return $prefixe . str_pad((string) ($this->dernierNumero(self::TABLES[$type], $prefixe) + 1), 4, '0', STR_PAD_LEFT);
        } finally {
            if ($verrou !== null) {
                $this->db->query('SELECT RELEASE_LOCK(?)', [$verrou]);
            }
        }
    }

    private function dernierNumero(string $table, string $prefixe): int
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $resultat = $this->db->query(
                'SELECT MAX(CAST(SUBSTRING_INDEX(`reference`, \'-\', -1) AS UNSIGNED)) AS dernier '
                . 'FROM `' . $table . '` WHERE `reference` LIKE ?',
                [$prefixe . '%']
            )->getRowArray();

            return (int) ($resultat['dernier'] ?? 0);
        }

        $references = $this->db
            ->table($table)
            ->select('reference')
            ->like('reference', $prefixe, 'after')
            ->get()
            ->getResultArray();

        $dernier = 0;

        foreach ($references as $ligne) {
            if (preg_match('/-(\d+)$/', (string) $ligne['reference'], $parties) === 1) {
                $dernier = max($dernier, (int) $parties[1]);
            }
        }

        return $dernier;
    }
}
