<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class BonReceptionLigneModel extends Model
{
    protected $table            = 'bon_reception_ligne';
    protected $primaryKey       = 'id_br_ligne';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'id_br',
        'id_bc_ligne',
        'quantite_recue',
        'quantite_acceptee',
        'quantite_quarantaine',
        'quantite_refusee_qualite',
        'quantite_refusee_surplus',
        'date_peremption',
        'commentaire',
    ];
}