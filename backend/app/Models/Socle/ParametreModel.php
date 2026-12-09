<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class ParametreModel extends Model
{
    protected $table            = 'parametre';
    protected $primaryKey       = 'cle';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = ['cle', 'valeur', 'description'];
    protected $useTimestamps    = false;
}
