<?php

namespace App\Models\Stock;

use CodeIgniter\Model;

class MouvementStockModel extends Model
{
    protected $table            = 'mouvement_stock';
    protected $primaryKey       = 'id_mouvement';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_produit',
        'compteur_source',
        'compteur_cible',
        'quantite',
        'type_document',
        'id_document',
        'id_utilisateur',
    ];

    protected $validationRules = [
        'id_produit'       => 'required|is_natural_no_zero',
        'compteur_source'  => 'permit_empty|in_list[DISPONIBLE,RESERVE,EN_ROUTE,QUARANTAINE,A_RETOURNER]',
        'compteur_cible'   => 'permit_empty|in_list[DISPONIBLE,RESERVE,EN_ROUTE,QUARANTAINE,A_RETOURNER]',
        'quantite'         => 'required|decimal|greater_than[0]',
        'type_document'    => 'required|max_length[30]',
        'id_document'      => 'required|is_natural_no_zero',
        'id_utilisateur'   => 'required|is_natural_no_zero',
    ];
}
