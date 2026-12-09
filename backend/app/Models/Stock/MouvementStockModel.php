<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class MouvementStockModel extends Model
{
    protected $table            = 'mouvement_stock';
    protected $primaryKey       = 'id_mouvement';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_produit',
        'compteur_source',
        'compteur_cible',
        'quantite',
        'type_document',
        'id_document',
        'id_utilisateur',
    ];
    protected $useTimestamps = false;
}
