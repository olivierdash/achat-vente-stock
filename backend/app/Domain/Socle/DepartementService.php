<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\DepartementModel;
use App\Models\Socle\UtilisateurModel;

class DepartementService
{
    private const NIVEAUX_MAX = 50;

    private DepartementModel $departements;
    private UtilisateurModel $utilisateurs;

    public function __construct(?DepartementModel $departements = null, ?UtilisateurModel $utilisateurs = null)
    {
        $this->departements = $departements ?? new DepartementModel();
        $this->utilisateurs = $utilisateurs ?? new UtilisateurModel();
    }

    public function lister(): array
    {
        return $this->departements->findAll();
    }

    public function creer(string $titre, ?int $idParent = null): int
    {
        $titre = $this->titreValide($titre);

        if ($idParent !== null) {
            $this->exiger($idParent);
        }

        return (int) $this->departements->insert([
            'titre'                 => $titre,
            'id_departement_parent' => $idParent,
        ]);
    }

    public function modifier(int $id, string $titre, ?int $idParent = null): void
    {
        $this->exiger($id);
        $titre = $this->titreValide($titre);

        if ($idParent !== null) {
            $this->exiger($idParent);
            $this->verifierSansCycle($id, $idParent);
        }

        $this->departements->update($id, [
            'titre'                 => $titre,
            'id_departement_parent' => $idParent,
        ]);
    }

    public function definirManager(int $id, ?int $idManager): void
    {
        $this->exiger($id);

        if ($idManager !== null) {
            $manager = $this->utilisateurs->trouverParId($idManager);

            if ($manager === null) {
                throw new RegleMetierException('UTILISATEUR_INTROUVABLE', "Cet utilisateur n'existe pas.", 404);
            }
            if ((int) $manager['actif'] !== 1) {
                throw new RegleMetierException('UTILISATEUR_INACTIF', 'Un manager doit avoir un compte actif.');
            }
        }

        $this->departements->update($id, ['id_manager' => $idManager]);
    }

    private function titreValide(string $titre): string
    {
        $titre = trim($titre);

        if ($titre === '') {
            throw new RegleMetierException('TITRE_REQUIS', 'Le titre du département est obligatoire.');
        }

        return $titre;
    }

    private function exiger(int $id): array
    {
        $departement = $this->departements->find($id);

        if ($departement === null) {
            throw new RegleMetierException('DEPARTEMENT_INTROUVABLE', "Ce département n'existe pas.", 404);
        }

        return $departement;
    }

    private function verifierSansCycle(int $id, int $idParent): void
    {
        $courant = $idParent;
        $niveau  = 0;

        while ($courant !== null && $niveau < self::NIVEAUX_MAX) {
            if ($courant === $id) {
                throw new RegleMetierException('DEPARTEMENT_CYCLE', 'Un département ne peut pas être placé sous lui-même.');
            }

            $departement = $this->departements->find($courant);
            $parent      = $departement['id_departement_parent'] ?? null;
            $courant     = $parent !== null ? (int) $parent : null;
            $niveau++;
        }
    }

    public function trouver(int $id): array
    {
        $d = $this->departements->find($id);
        if (!$d) {
            throw new \App\Exceptions\RegleMetierException(
                'DEPARTEMENT_INTROUVABLE',
                'Département introuvable',
                404
            );
        }
        return $d;
    }
}
