<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\UtilisateurModel;

class UtilisateurService
{
    private UtilisateurModel $utilisateurs;

    public function __construct(?UtilisateurModel $utilisateurs = null)
    {
        $this->utilisateurs = $utilisateurs ?? new UtilisateurModel();
    }

    public function lister(): array
    {
        return $this->utilisateurs->orderBy('nom', 'ASC')->findAll();
    }

    public function trouver(int $id): array
    {
        $u = $this->utilisateurs->find($id);
        if (!$u) {
            throw new RegleMetierException('UTILISATEUR_INTROUVABLE', 'Utilisateur introuvable', 404);
        }
        return $u;
    }

    public function creer(array $data): int
    {
        $this->valider($data, null);
        $mdp = (string) ($data['mot_de_passe'] ?? '');
        if (strlen($mdp) < 8) {
            throw new RegleMetierException('MOT_DE_PASSE_FAIBLE', 'Le mot de passe doit contenir au moins 8 caractères');
        }
        $data['mot_de_passe'] = password_hash($mdp, PASSWORD_DEFAULT);
        $data['actif'] = true;
        return (int) $this->utilisateurs->insert($data);
    }

    public function modifier(int $id, array $data): void
    {
        $this->trouver($id);
        $this->valider($data, $id);
        unset($data['mot_de_passe'], $data['id_utilisateur']);
        $this->utilisateurs->update($id, $data);
    }

    public function desactiver(int $id, int $idActuel): void
    {
        $this->trouver($id);
        if ($id === $idActuel) {
            throw new RegleMetierException('AUTO_DESACTIVATION', 'Vous ne pouvez pas désactiver votre propre compte');
        }
        $this->utilisateurs->update($id, ['actif' => false]);
    }

    private function valider(array $data, ?int $idExistant): void
    {
        if (empty($data['nom'])) {
            throw new RegleMetierException('NOM_OBLIGATOIRE', 'Le nom est obligatoire');
        }
        if (empty($data['email']) || !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new RegleMetierException('EMAIL_INVALIDE', "L'email est invalide");
        }
        $existant = $this->utilisateurs->where('email', $data['email'])->first();
        if ($existant && (int) $existant['id_utilisateur'] !== $idExistant) {
            throw new RegleMetierException('EMAIL_DEJA_UTILISE', 'Cet email est déjà utilisé');
        }
        if (empty($data['id_role'])) {
            throw new RegleMetierException('ROLE_OBLIGATOIRE', 'Le rôle est obligatoire');
        }
        if (empty($data['id_departement'])) {
            throw new RegleMetierException('DEPARTEMENT_OBLIGATOIRE', 'Le département est obligatoire');
        }
    }
}
