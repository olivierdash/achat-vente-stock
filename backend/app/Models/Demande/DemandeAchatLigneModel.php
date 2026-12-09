<?php

namespace App\Models\Demande;

use CodeIgniter\Model;

class DemandeAchatLigneModel extends Model
{
    protected $table            = 'demande_achat_ligne';
    protected $primaryKey       = 'id_ligne';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_demande_achat',
        'id_produit',
        'quantite_besoin',
        'quantite_a_acheter',
    ];
    protected $useTimestamps = false;
}
