<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class SurplusConserveModel extends Model
{
    protected $table            = 'surplus_conserve';
    protected $primaryKey       = 'id_surplus';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_retour',
        'id_br_ligne',
        'id_demande_achat',
        'quantite',
        'statut',
        'date_creation',
        'date_decision',
    ];
}