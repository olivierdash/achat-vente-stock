<?php

namespace App\Controllers\Api\V1\Facturation;

use App\Controllers\Api\V1\BaseApiController;
use Config\Services;

class NotificationController extends BaseApiController
{
    protected $notificationService;

    public function __construct()
    {
        // On récupère le service officiel fourni par le Socle d'Olivier
        $this->notificationService = model('App\Models\Socle\NotificationModel'); 
    }

    /**
     * GET /api/v1/notifications
     */
    public function index()
    {
        $idUtilisateur = $this->request->getStage('user_id') ?? 1;
        // Lister les alertes de l'utilisateur connecté via le service officiel
        $donnees = $this->notificationService->where('id_destinataire', $idUtilisateur)->orderBy('id_notification', 'DESC')->findAll();

        return $this->respond(['ok' => true, 'data' => $donnees]);
    }

    /**
     * GET /api/v1/notifications/non-lues/nombre
     */
    public function nombreNonLues()
    {
        $idUtilisateur = $this->request->getStage('user_id') ?? 1;
        $nombre = $this->notificationService->where('id_destinataire', $idUtilisateur)->where('est_lu', 0)->countAllResults();

        return $this->respond(['ok' => true, 'data' => ['nombre' => $nombre]]);
    }

    /**
     * POST /api/v1/notifications/{id}/lue
     */
    public function marquerLue(int $id)
    {
        $this->notificationService->update($id, ['est_lu' => 1]);
        return $this->respond(['ok' => true, 'data' => ['message' => 'Notification marquée comme lue.']]);
    }

    /**
     * POST /api/v1/notifications/tout-lire
     */
    public function toutLire()
    {
        $idUtilisateur = $this->request->getStage('user_id') ?? 1;
        $this->notificationService->where('id_destinataire', $idUtilisateur)->where('est_lu', 0)->set(['est_lu' => 1])->update();
        
        return $this->respond(['ok' => true, 'data' => ['message' => 'Toutes les notifications ont été lues.']]);
    }
}
