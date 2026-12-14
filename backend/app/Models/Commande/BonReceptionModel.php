<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class BonReceptionModel extends Model
{
    protected $table            = 'bon_reception';
    protected $primaryKey       = 'id_br';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'reference',
        'id_bl',
        'id_magasinier',
        'date_reception',
        'statut',
    ];
}