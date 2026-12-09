<?php

namespace App\Domain\Socle;

use App\Models\Socle\RoleModel;

/**
 * Vérification des rôles d'un utilisateur.
 */
class RoleService
{
    private RoleModel $roles;

    /**
     * @var array<int, array<string, mixed>|null>
     */
    private array $cacheRoles = [];

    public function __construct(?RoleModel $roles = null)
    {
        $this->roles = $roles ?? new RoleModel();
    }

    /**
     * Vrai si l'utilisateur possède le rôle demandé.
     *
     * @param array<string, mixed> $utilisateur
     */
    public function aRole(array $utilisateur, string $libelle): bool
    {
        $idRole = isset($utilisateur['id_role']) ? (int) $utilisateur['id_role'] : 0;

        if ($idRole <= 0) {
            return false;
        }

        $role = $this->role($idRole);

        return $role !== null
            && strtoupper(trim((string) $role['libelle'])) === strtoupper(trim($libelle));
    }

    public function libelle(int $idRole): ?string
    {
        $role = $this->role($idRole);

        return $role === null ? null : (string) $role['libelle'];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function role(int $idRole): ?array
    {
        if (! array_key_exists($idRole, $this->cacheRoles)) {
            $this->cacheRoles[$idRole] = $this->roles->find($idRole);
        }

        return $this->cacheRoles[$idRole];
    }
}
