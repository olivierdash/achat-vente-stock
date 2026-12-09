<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table            = 'notification';
    protected $primaryKey       = 'id_notification';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'id_destinataire',
        'type',
        'message',
        'type_cible',
        'id_cible',
    ];
    protected $useTimestamps = false;
}
