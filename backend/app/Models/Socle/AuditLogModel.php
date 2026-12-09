<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table            = 'audit_log';
    protected $primaryKey       = 'id_audit';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_utilisateur',
        'action',
        'type_cible',
        'id_cible',
        'details',
    ];
    protected $useTimestamps = false;
}
