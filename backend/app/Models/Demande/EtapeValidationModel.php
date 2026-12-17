<?php

namespace App\Models\Demande;

use CodeIgniter\Model;

class EtapeValidationModel extends Model
{
    protected $table            = 'etape_validation';
    protected $primaryKey       = 'id_etape';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_demande_achat',
        'ordre',
        'id_validateur_attendu',
        'id_role_attendu',
        'id_validateur_reel',
        'decision',
        'date_reception_etape',
        'rappel_envoye',
        'id_escalade_vers',
        'date_escalade',
        'date_decision',
        'commentaire',
    ];
    protected $useTimestamps = false;
}
