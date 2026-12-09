<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class SequenceReferenceModel extends Model
{
    protected $table            = 'sequence_reference';
    protected $primaryKey       = 'type_reference';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $allowedFields    = ['type_reference', 'annee', 'dernier_numero'];
}