<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\NotificationModel;
use App\Models\Socle\RoleModel;
use App\Models\Socle\UtilisateurModel;
use Config\Achat;

/**
 * Notifications internes (table notification).
 */
class NotificationService
{
    private NotificationModel $notifications;

    private RoleModel $roles;

    private UtilisateurModel $utilisateurs;

    public function __construct(
        ?NotificationModel $notifications = null,
        ?RoleModel $roles = null,
        ?UtilisateurModel $utilisateurs = null
    ) {
        $this->notifications = $notifications ?? new NotificationModel();
        $this->roles         = $roles ?? new RoleModel();
        $this->utilisateurs  = $utilisateurs ?? new UtilisateurModel();
    }

    public function notifier(
        int $idDestinataire,
        string $type,
        string $message,
        ?string $typeCible = null,
        ?int $idCible = null
    ): void {
        $type = $this->validerType($type);

        if ($idDestinataire <= 0) {
            throw new RegleMetierException('DESTINATAIRE_INVALIDE', 'Le destinataire de la notification est invalide.');
        }

        $message = trim($message);

        if ($message === '') {
            throw new RegleMetierException('MESSAGE_NOTIFICATION_VIDE', 'Le message de la notification est obligatoire.');
        }

        if (mb_strlen($message) > 255) {
            throw new RegleMetierException(
                'MESSAGE_NOTIFICATION_TROP_LONG',
                'Le message de la notification ne peut pas dépasser 255 caractères.'
            );
        }

        if ($typeCible !== null && trim($typeCible) === '') {
            $typeCible = null;
        }

        $insere = $this->notifications->insert([
            'id_destinataire' => $idDestinataire,
            'type'            => $type,
            'message'         => $message,
            'type_cible'      => $typeCible,
            'id_cible'        => $idCible,
        ]);

        if ($insere === false) {
            throw new RegleMetierException('NOTIFICATION_ECHOUEE', 'La notification n\'a pas pu être enregistrée.', 500);
        }
    }

    /**
     * Notifie tous les utilisateurs qui portent le rôle demandé.
     */
    public function notifierRole(
        string $libelleRole,
        string $type,
        string $message,
        ?string $typeCible = null,
        ?int $idCible = null,
        ?int $sauf = null
    ): void {
        $libelleRole = strtoupper(trim($libelleRole));

        if ($libelleRole === '') {
            throw new RegleMetierException('ROLE_VIDE', 'Le rôle à notifier est obligatoire.');
        }

        $role = $this->roles->where('libelle', $libelleRole)->first();

        if ($role === null) {
            throw new RegleMetierException('ROLE_INTROUVABLE', 'Le rôle "' . $libelleRole . '" n\'existe pas.', 404);
        }

        $requete = $this->utilisateurs->where('id_role', (int) $role['id_role']);

        // Le schéma actuel ne contient pas la colonne actif ; on la filtre
        // uniquement si elle est présente (compatibilité avec les évolutions).
        if ($this->utilisateurs->db->fieldExists('actif', 'utilisateur')) {
            $requete->where('actif', 1);
        }

        $utilisateurs = $requete->findAll();

        foreach ($utilisateurs as $utilisateur) {
            $idDestinataire = (int) $utilisateur['id_utilisateur'];

            if ($sauf !== null && $idDestinataire === $sauf) {
                continue;
            }

            $this->notifier($idDestinataire, $type, $message, $typeCible, $idCible);
        }
    }

    private function validerType(string $type): string
    {
        $type = strtoupper(trim($type));

        if (! in_array($type, Achat::TYPES_NOTIFICATION, true)) {
            throw new RegleMetierException(
                'TYPE_NOTIFICATION_INVALIDE',
                'Le type de notification doit être : ' . implode(', ', Achat::TYPES_NOTIFICATION) . '.'
            );
        }

        return $type;
    }
}
