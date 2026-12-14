<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class BonLivraisonModel extends Model
{
    protected $table            = 'bon_livraison';
    protected $primaryKey       = 'id_bl';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_bc',
        'reference_fournisseur',
        'date_livraison',
        'id_saisi_par',
        'date_saisie',
    ];
}