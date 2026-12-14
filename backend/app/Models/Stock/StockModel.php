<?php

namespace App\Models\Stock;

use CodeIgniter\Model;
use InvalidArgumentException;
use RuntimeException;

class StockModel extends Model
{
    protected $table            = 'stock';
    protected $primaryKey       = 'id_produit';
    protected $returnType       = 'array';
    protected $useAutoIncrement = false;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'disponible',
        'reserve',
        'en_route',
        'quarantaine',
        'a_retourner',
    ];

    private const COLONNES = [
        'DISPONIBLE'   => 'disponible',
        'RESERVE'      => 'reserve',
        'EN_ROUTE'     => 'en_route',
        'QUARANTAINE'  => 'quarantaine',
        'A_RETOURNER'  => 'a_retourner',
    ];

    public function retirer(int $idProduit, string $compteur, string $quantite): bool
    {
        $colonne = $this->colonne($compteur);
        $table   = $this->db->protectIdentifiers($this->table, true);
        $id      = $this->db->protectIdentifiers($this->primaryKey);
        $champ   = $this->db->protectIdentifiers($colonne);

        $sql = "UPDATE {$table} SET {$champ} = {$champ} - ?"
            . " WHERE {$id} = ? AND {$champ} >= ?";
        $params = [$quantite, $idProduit, $quantite];

        if ($compteur === 'DISPONIBLE') {
            $disponible = $this->db->protectIdentifiers('disponible');
            $reserve    = $this->db->protectIdentifiers('reserve');
            $sql       .= " AND {$disponible} - ? >= {$reserve}";
            $params[]   = $quantite;
        }

        $resultat = $this->db->query($sql, $params);

        if ($resultat === false) {
            throw new RuntimeException('Impossible de retirer la quantité du stock.');
        }

        return $this->db->affectedRows() === 1;
    }

    public function ajouter(int $idProduit, string $compteur, string $quantite): bool
    {
        $colonne = $this->colonne($compteur);
        $table   = $this->db->protectIdentifiers($this->table, true);
        $id      = $this->db->protectIdentifiers($this->primaryKey);
        $champ   = $this->db->protectIdentifiers($colonne);

        $sql = "UPDATE {$table} SET {$champ} = {$champ} + ?"
            . " WHERE {$id} = ? AND {$champ} + ? <= 999999999.999";
        $params = [$quantite, $idProduit, $quantite];

        if ($compteur === 'RESERVE') {
            $disponible = $this->db->protectIdentifiers('disponible');
            $sql       .= " AND {$champ} + ? <= {$disponible}";
            $params[]   = $quantite;
        }

        $resultat = $this->db->query($sql, $params);

        if ($resultat === false) {
            throw new RuntimeException('Impossible d’ajouter la quantité au stock.');
        }

        return $this->db->affectedRows() === 1;
    }

    private function colonne(string $compteur): string
    {
        if (! isset(self::COLONNES[$compteur])) {
            throw new InvalidArgumentException('Compteur de stock invalide.');
        }

        return self::COLONNES[$compteur];
    }
}
