<?php

namespace App\Domain\Socle;

use App\Exceptions\RegleMetierException;
use App\Models\Socle\CategorieProduitModel;
use App\Models\Socle\CategorieDepartementModel;
use App\Models\Socle\ProduitModel;
use App\Models\Socle\FournisseurModel;

class CatalogueService
{
    private CategorieProduitModel $categories;
    private CategorieDepartementModel $catDep;
    private ProduitModel $produits;
    private FournisseurModel $fournisseurs;

    public function __construct(
        ?CategorieProduitModel $categories = null,
        ?CategorieDepartementModel $catDep = null,
        ?ProduitModel $produits = null,
        ?FournisseurModel $fournisseurs = null
    ) {
        $this->categories  = $categories ?? new CategorieProduitModel();
        $this->catDep      = $catDep ?? new CategorieDepartementModel();
        $this->produits    = $produits ?? new ProduitModel();
        $this->fournisseurs = $fournisseurs ?? new FournisseurModel();
    }

    // ========== CATEGORIES ==========
    
    public function listerCategories(): array
    {
        return $this->categories->orderBy('nom', 'ASC')->findAll();
    }

    public function trouverCategorie(int $id): array
    {
        $c = $this->categories->find($id);
        if (!$c) {
            throw new RegleMetierException('CATEGORIE_INTROUVABLE', 'Catégorie introuvable', 404);
        }
        return $c;
    }

    public function creerCategorie(array $data): int
    {
        $this->validerCategorie($data, null);
        return (int) $this->categories->insert([
            'nom'                => trim($data['nom']),
            'seuil_ecart_pct'    => $data['seuil_ecart_pct'] ?? null,
            'seuil_ecart_montant'=> $data['seuil_ecart_montant'] ?? null,
        ]);
    }

    public function modifierCategorie(int $id, array $data): void
    {
        $this->trouverCategorie($id);
        $this->validerCategorie($data, $id);
        $this->categories->update($id, [
            'nom'                => trim($data['nom']),
            'seuil_ecart_pct'    => $data['seuil_ecart_pct'] ?? null,
            'seuil_ecart_montant'=> $data['seuil_ecart_montant'] ?? null,
        ]);
    }

    public function definirCategoriesDepartement(int $idCategorie, array $idsDepartements): void
    {
        $this->trouverCategorie($idCategorie);
        $this->catDep->where('id_categorie', $idCategorie)->delete();
        foreach ($idsDepartements as $idDep) {
            $this->catDep->insert(['id_categorie' => $idCategorie, 'id_departement' => $idDep]);
        }
    }

    private function validerCategorie(array $data, ?int $idExistant): void
    {
        if (empty(trim($data['nom'] ?? ''))) {
            throw new RegleMetierException('NOM_CATEGORIE_OBLIGATOIRE', 'Le nom est obligatoire');
        }
        $existant = $this->categories->where('nom', trim($data['nom']))->first();
        if ($existant && (int) $existant['id_categorie'] !== $idExistant) {
            throw new RegleMetierException('CATEGORIE_DEJA_EXISTANTE', 'Ce nom de catégorie existe déjà');
        }
        if (isset($data['seuil_ecart_pct']) && $data['seuil_ecart_pct'] < 0) {
            throw new RegleMetierException('SEUIL_PCT_INVALIDE', 'Le seuil % doit être >= 0');
        }
    }

    // ========== PRODUITS ==========
    
    public function listerProduits(): array
    {
        return $this->produits->where('actif', true)->orderBy('code', 'ASC')->findAll();
    }

    public function trouverProduit(int $id): array
    {
        $p = $this->produits->find($id);
        if (!$p) {
            throw new RegleMetierException('PRODUIT_INTROUVABLE', 'Produit introuvable', 404);
        }
        return $p;
    }

    public function creerProduit(array $data): int
    {
        $this->validerProduit($data, null);
        return (int) $this->produits->insert([
            'code'                         => trim($data['code']),
            'nom'                          => trim($data['nom']),
            'unite'                        => trim($data['unite']),
            'id_categorie'                 => (int) $data['id_categorie'],
            'surplus_autorise'             => (bool) ($data['surplus_autorise'] ?? false),
            'tolerance_pct'                => $data['tolerance_pct'] ?? 0,
            'perissable'                   => (bool) ($data['perissable'] ?? false),
            'duree_max_quarantaine_jours'  => (int) $data['duree_max_quarantaine_jours'],
            'actif'                        => true,
        ]);
    }

    public function modifierProduit(int $id, array $data): void
    {
        $this->trouverProduit($id);
        $this->validerProduit($data, $id);
        $this->produits->update($id, [
            'code'                         => trim($data['code']),
            'nom'                          => trim($data['nom']),
            'unite'                        => trim($data['unite']),
            'id_categorie'                 => (int) $data['id_categorie'],
            'surplus_autorise'             => (bool) ($data['surplus_autorise'] ?? false),
            'tolerance_pct'                => $data['tolerance_pct'] ?? 0,
            'perissable'                   => (bool) ($data['perissable'] ?? false),
            'duree_max_quarantaine_jours'  => (int) $data['duree_max_quarantaine_jours'],
        ]);
    }

    public function desactiverProduit(int $id): void
    {
        $this->trouverProduit($id);
        $this->produits->update($id, ['actif' => false]);
    }

    private function validerProduit(array $data, ?int $idExistant): void
    {
        if (empty(trim($data['code'] ?? ''))) {
            throw new RegleMetierException('CODE_OBLIGATOIRE', 'Le code produit est obligatoire');
        }
        $existant = $this->produits->where('code', trim($data['code']))->first();
        if ($existant && (int) $existant['id_produit'] !== $idExistant) {
            throw new RegleMetierException('CODE_DEJA_UTILISE', 'Ce code produit existe déjà');
        }
        if (empty(trim($data['nom'] ?? ''))) {
            throw new RegleMetierException('NOM_PRODUIT_OBLIGATOIRE', 'Le nom du produit est obligatoire');
        }
        if (empty(trim($data['unite'] ?? ''))) {
            throw new RegleMetierException('UNITE_OBLIGATOIRE', "L'unité est obligatoire");
        }
        if (empty($data['id_categorie'])) {
            throw new RegleMetierException('CATEGORIE_OBLIGATOIRE', 'La catégorie est obligatoire');
        }
        // Valeurs par défaut pour éviter les erreurs SQL
        $data['tolerance_pct'] = $data['tolerance_pct'] ?? 0;
        $data['duree_max_quarantaine_jours'] = $data['duree_max_quarantaine_jours'] ?? 7;

        if ($data['tolerance_pct'] < 0) {
            throw new RegleMetierException('TOLERANCE_INVALIDE', 'La tolérance doit être >= 0');
        }
        if ($data['duree_max_quarantaine_jours'] <= 0) {
            throw new RegleMetierException('DUREE_QUARANTAINE_INVALIDE', 'La durée de quarantaine doit être > 0');
        }
    }
    
    // ========== FOURNISSEURS ==========

    public function listerFournisseurs(): array
    {
        return $this->fournisseurs->where('actif', true)->orderBy('nom', 'ASC')->findAll();
    }

    public function trouverFournisseur(int $id): array
    {
        $f = $this->fournisseurs->find($id);
        if (!$f) {
            throw new RegleMetierException('FOURNISSEUR_INTROUVABLE', 'Fournisseur introuvable', 404);
        }
        return $f;
    }

    public function creerFournisseur(array $data): int
    {
        $this->validerFournisseur($data);
        return (int) $this->fournisseurs->insert([
            'nom'                 => trim($data['nom']),
            'email'               => $data['email'] ?? null,
            'telephone'           => $data['telephone'] ?? null,
            'delai_retour_jours'  => $data['delai_retour_jours'] ?? 15,
            'actif'               => true,
        ]);
    }

    public function modifierFournisseur(int $id, array $data): void
    {
        $this->trouverFournisseur($id);
        $this->validerFournisseur($data);
        $this->fournisseurs->update($id, [
            'nom'                 => trim($data['nom']),
            'email'               => $data['email'] ?? null,
            'telephone'           => $data['telephone'] ?? null,
            'delai_retour_jours'  => $data['delai_retour_jours'] ?? 15,
        ]);
    }

    public function desactiverFournisseur(int $id): void
    {
        $this->trouverFournisseur($id);
        $this->fournisseurs->update($id, ['actif' => false]);
    }

    private function validerFournisseur(array $data): void
    {
        if (empty(trim($data['nom'] ?? ''))) {
            throw new RegleMetierException('NOM_FOURNISSEUR_OBLIGATOIRE', 'Le nom est obligatoire');
        }
        $data['delai_retour_jours'] = $data['delai_retour_jours'] ?? 15;
        if ($data['delai_retour_jours'] <= 0) {
            throw new RegleMetierException('DELAI_RETOUR_INVALIDE', 'Le délai de retour doit être > 0');
        }
    }
}