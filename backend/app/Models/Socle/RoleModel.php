<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class RoleModel extends Model
{
    protected $table         = 'roles';
    protected $primaryKey    = 'id_role';
    protected $returnType    = 'array';
    protected $allowedFields = ['libelle'];
}