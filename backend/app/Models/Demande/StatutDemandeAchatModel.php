<?php

namespace App\Models\Demande;

use CodeIgniter\Model;

class StatutDemandeAchatModel extends Model
{
    protected $table            = 'statut_demande_achat';
    protected $primaryKey       = 'id_statut';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['libelle'];
    protected $useTimestamps    = false;
}
