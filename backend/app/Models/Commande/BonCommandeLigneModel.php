<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class BonCommandeLigneModel extends Model
{
    protected $table            = 'bon_commande_ligne';
    protected $primaryKey       = 'id_bc_ligne';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_bc',
        'id_produit',
        'quantite_commandee',
        'prix_unitaire',
        'quantite_acceptee_cumulee',
        'date_promise',
        'nb_relances',
        'rappel_reliquat_envoye',
        'id_escalade_vers',
        'date_escalade',
        'statut_ligne',
    ];
}