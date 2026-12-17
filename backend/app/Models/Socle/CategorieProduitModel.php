<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class CategorieProduitModel extends Model
{
    protected $table            = 'categorie_produit';
    protected $primaryKey       = 'id_categorie';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['nom', 'seuil_ecart_pct', 'seuil_ecart_montant'];
    protected $useTimestamps    = false;
}
