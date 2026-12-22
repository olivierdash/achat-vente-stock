<?php

namespace App\Models\Demande;

use CodeIgniter\Model;

class ProformaModel extends Model
{
    protected $table            = 'proforma';
    protected $primaryKey       = 'id_proforma';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_demande_achat',
        'id_fournisseur',
        'delai_livraison_jours',
        'delai_paiement_jours',
    ];
    protected $useTimestamps = false;
}
