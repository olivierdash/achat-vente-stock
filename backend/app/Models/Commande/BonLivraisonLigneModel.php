<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class BonLivraisonLigneModel extends Model
{
    protected $table            = 'bon_livraison_ligne';
    protected $primaryKey       = 'id_bl_ligne';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_bl',
        'id_bc_ligne',
        'quantite_annoncee',
    ];
}