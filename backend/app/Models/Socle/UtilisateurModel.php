<?php

namespace App\Models\Socle;

use CodeIgniter\Model;

class UtilisateurModel extends Model
{
    protected $table         = 'utilisateur';
    protected $primaryKey    = 'id_utilisateur';
    protected $returnType    = 'array';
    protected $allowedFields = ['nom', 'email', 'mot_de_passe', 'id_role', 'id_departement', 'actif'];

    public function trouverParEmail(string $email): ?array
    {
        return $this->avecRole()->where('utilisateur.email', $email)->first();
    }

    public function trouverParId(int $id): ?array
    {
        return $this->avecRole()->where('utilisateur.id_utilisateur', $id)->first();
    }

    private function avecRole(): static
    {
        return $this->select('utilisateur.*, roles.libelle AS role')
            ->join('roles', 'roles.id_role = utilisateur.id_role');
    }

    public function premierActifDeRole(string $role, int $sauf = 0): ?array
    {
        return $this->avecRole()
            ->where('roles.libelle', $role)
            ->where('utilisateur.actif', 1)
            ->where('utilisateur.id_utilisateur !=', $sauf)
            ->orderBy('utilisateur.id_utilisateur', 'ASC')
            ->first();
    }

    public function tousActifsDeRole(string $role, int $sauf = 0): array
    {
        return $this->avecRole()
            ->where('roles.libelle', $role)
            ->where('utilisateur.actif', 1)
            ->where('utilisateur.id_utilisateur !=', $sauf)
            ->findAll();
    }
}
