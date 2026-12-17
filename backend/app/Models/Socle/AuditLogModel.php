<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table         = 'audit_log';
    protected $primaryKey    = 'id_audit';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_utilisateur', 'action', 'type_cible', 'id_cible', 'details'];
}
