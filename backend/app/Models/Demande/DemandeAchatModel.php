<?php

namespace App\Models\Demande;

use CodeIgniter\Model;

class DemandeAchatModel extends Model
{
    protected $table            = 'demande_achat';
    protected $primaryKey       = 'id_demande_achat';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'reference',
        'id_demandeur',
        'id_departement',
        'date_souhaitee',
        'priorite',
        'motif',
        'id_statut',
        'id_proforma_choisi',
        'derogation',
        'commentaire_choix',
        'id_retour_origine',
    ];
    protected $useTimestamps = false;
}
