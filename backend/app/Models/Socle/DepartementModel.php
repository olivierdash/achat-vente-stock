<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class DepartementModel extends Model
{
    protected $table            = 'departement';
    protected $primaryKey       = 'id_departement';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['titre', 'id_departement_parent', 'id_manager'];
    protected $useTimestamps    = false;
}
