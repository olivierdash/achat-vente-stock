<?php

declare(strict_types=1);

namespace App\Models\Commande;

use CodeIgniter\Model;

class BonRetourModel extends Model
{
    protected $table            = 'bon_retour';
    protected $primaryKey       = 'id_retour';
    protected $returnType       = 'array';
    protected $useAutoIncrement = true;
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'reference',
        'id_br_ligne',
        'id_fournisseur',
        'quantite',
        'motif',
        'statut',
        'date_creation',
        'date_limite',
        'date_enlevement_prevue',
        'rappel_envoye',
        'id_escalade_vers',
        'date_escalade',
        'id_confirme_par',
        'date_cloture',
        'commentaire',
    ];
}