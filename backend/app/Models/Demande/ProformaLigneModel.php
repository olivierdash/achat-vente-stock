<?php

namespace App\Models\Demande;

use CodeIgniter\Model;

class ProformaLigneModel extends Model
{
    protected $table            = 'proforma_ligne';
    protected $primaryKey       = 'id_proforma_ligne';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_proforma',
        'id_ligne',
        'prix_unitaire',
    ];
    protected $useTimestamps = false;
}
