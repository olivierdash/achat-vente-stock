<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class NotificationModel extends Model
{
    protected $table         = 'notification';
    protected $primaryKey    = 'id_notification';
    protected $returnType    = 'array';
    protected $allowedFields = ['id_destinataire', 'type', 'message', 'type_cible', 'id_cible', 'est_lu'];
}