<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class FournisseurModel extends Model
{
    protected $table         = 'fournisseur';
    protected $primaryKey    = 'id_fournisseur';
    protected $returnType    = 'array';
    protected $allowedFields = ['nom', 'email', 'telephone', 'delai_retour_jours', 'actif'];
}