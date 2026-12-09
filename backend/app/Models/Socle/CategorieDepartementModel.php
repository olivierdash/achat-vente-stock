<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class CategorieDepartementModel extends Model
{
    protected $table            = 'categorie_departement';
    protected $primaryKey       = null;
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['id_categorie', 'id_departement'];
    protected $useTimestamps    = false;
}
