<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\NotificationModel;
use App\Models\Socle\UtilisateurModel;

class NotificationService
{
    private NotificationModel $notifications;
    private UtilisateurModel $utilisateurs;

    public function __construct(
        ?NotificationModel $notifications = null,
        ?UtilisateurModel $utilisateurs = null
    ) {
        $this->notifications = $notifications ?? new NotificationModel();
        $this->utilisateurs  = $utilisateurs ?? new UtilisateurModel();
    }

    public function notifier(int $idDestinataire, string $type, string $message, ?string $typeCible = null, ?int $idCible = null): void
    {
        $this->notifications->insert([
            'id_destinataire' => $idDestinataire,
            'type'            => $type,
            'message'         => mb_substr($message, 0, 255),
            'type_cible'      => $typeCible,
            'id_cible'        => $idCible,
            'est_lu'          => false,
        ]);
    }

    public function notifierRole(string $role, string $type, string $message, ?string $typeCible = null, ?int $idCible = null, ?int $sauf = null): void
    {
        $users = $this->utilisateurs->tousActifsDeRole($role, $sauf ?? 0);
        foreach ($users as $u) {
            $this->notifier((int) $u['id_utilisateur'], $type, $message, $typeCible, $idCible);
        }
    }

    public function lister(int $idUtilisateur, bool $nonLuesSeulement = false, int $limite = 50): array
    {
        $builder = $this->notifications->where('id_destinataire', $idUtilisateur);
        if ($nonLuesSeulement) {
            $builder->where('est_lu', false);
        }
        return $builder->orderBy('date_creation', 'DESC')->findAll($limite);
    }

    public function nombreNonLues(int $idUtilisateur): int
    {
        return $this->notifications
            ->where('id_destinataire', $idUtilisateur)
            ->where('est_lu', false)
            ->countAllResults();
    }

    public function marquerLue(int $idNotification, int $idUtilisateur): void
    {
        $notif = $this->notifications->find($idNotification);
        
        if (!$notif) {
            throw new RegleMetierException('NOTIFICATION_INTROUVABLE', 'Notification introuvable', 404);
        }
        if ((int) $notif['id_destinataire'] !== $idUtilisateur) {
            throw new RegleMetierException('NON_AUTORISE', "Vous ne pouvez pas modifier la notification d'un autre utilisateur", 403);
        }

        $this->notifications->update($idNotification, ['est_lu' => true]);
    }

    public function toutMarquerLu(int $idUtilisateur): void
    {
        $this->notifications
            ->where('id_destinataire', $idUtilisateur)
            ->where('est_lu', false)
            ->set(['est_lu' => true])
            ->update();
    }
}
