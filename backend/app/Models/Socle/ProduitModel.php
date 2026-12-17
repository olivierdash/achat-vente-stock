<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class ProduitModel extends Model
{
    protected $table            = 'produit';
    protected $primaryKey       = 'id_produit';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'code',
        'nom',
        'unite',
        'id_categorie',
        'surplus_autorise',
        'tolerance_pct',
        'perissable',
        'duree_max_quarantaine_jours',
        'actif',
    ];
    protected $useTimestamps = false;
}
