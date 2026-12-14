<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class DepartementModel extends Model
{
    protected $table         = 'departement';
    protected $primaryKey    = 'id_departement';
    protected $returnType    = 'array';
    protected $allowedFields = ['titre', 'id_departement_parent', 'id_manager'];
}