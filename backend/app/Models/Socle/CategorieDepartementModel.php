<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class CategorieDepartementModel extends Model
{
    protected $table         = 'categorie_departement';
    protected $primaryKey    = 'id_categorie'; // clé composite en base, on prend la 1ère pour CI4
    protected $returnType    = 'array';
    protected $allowedFields = ['id_categorie', 'id_departement'];
}
