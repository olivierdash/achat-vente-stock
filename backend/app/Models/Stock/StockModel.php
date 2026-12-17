<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class StockModel extends Model
{
    protected $table            = 'stock';
    protected $primaryKey       = 'id_produit';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_produit',
        'disponible',
        'reserve',
        'en_route',
        'quarantaine',
        'a_retourner',
    ];
    protected $useTimestamps = false;
}
