-- =====================================================
-- Données de démonstration (Scénario du Sucre)
-- Mot de passe pour TOUS les comptes : password123
-- (Si le hash ne fonctionne pas, régénérez-le avec :
--  php -r "echo password_hash('password123', PASSWORD_DEFAULT);" )
-- =====================================================

-- 1. Nettoyage (dans l'ordre inverse des dépendances)
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE TABLE departement;
TRUNCATE TABLE utilisateur;
TRUNCATE TABLE categorie_produit;
TRUNCATE TABLE categorie_departement;
TRUNCATE TABLE produit;
TRUNCATE TABLE fournisseur;
TRUNCATE TABLE stock;
SET FOREIGN_KEY_CHECKS = 1;

-- 2. Départements
INSERT INTO departement (id_departement, titre, id_departement_parent) VALUES
(1, 'Direction Générale', NULL),
(2, 'Production', 1),
(3, 'Atelier', 2),
(4, 'Informatique', 1),
(5, 'Achat', 1),
(6, 'Magasin', 1),
(7, 'Finance', 1);

-- 3. Utilisateurs (mot de passe = password123)
-- Hash généré avec password_hash('password123', PASSWORD_DEFAULT)
-- mot de passe commun , password
INSERT INTO utilisateur (id_utilisateur, nom, email, mot_de_passe, id_role, id_departement, actif) VALUES
(1, 'Rasoa (DG)', 'dg@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 4, 1, 1),
(2, 'Rasoa (Prod)', 'prod@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 2, 1),
(3, 'Rakoto (Atelier)', 'atelier@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 3, 1),
(4, 'Jean (Atelier)', 'jean@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 3, 1),
(5, 'Achat1', 'achat@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 5, 1),
(6, 'Magasinier1', 'magasinier@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 5, 6, 1),
(7, 'Finance1', 'finance@test.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 7, 1);

-- 4. Managers (après insertion des utilisateurs)
UPDATE departement SET id_manager = 2 WHERE id_departement = 2; -- Prod = Rasoa
UPDATE departement SET id_manager = 3 WHERE id_departement = 3; -- Atelier = Rakoto
UPDATE departement SET id_manager = 5 WHERE id_departement = 5; -- Achat = Achat1
UPDATE departement SET id_manager = 6 WHERE id_departement = 6; -- Magasin = Magasinier1
UPDATE departement SET id_manager = 7 WHERE id_departement = 7; -- Finance = Finance1

-- 5. Catégories et permissions
INSERT INTO categorie_produit (id_categorie, nom) VALUES
(1, 'Matières premières'),
(2, 'Matériel informatique');

INSERT INTO categorie_departement (id_categorie, id_departement) VALUES
(1, 2), (1, 3), (1, 5), -- Prod, Atelier, Achat -> Matières premières
(2, 4);                 -- Info -> Matériel info

-- 6. Produits (L'exemple du document métier)
INSERT INTO produit (id_produit, code, nom, unite, id_categorie, surplus_autorise, tolerance_pct, perissable, duree_max_quarantaine_jours) VALUES
(1, 'SUC-001', 'Sucre blanc', 't', 1, 1, 20.00, 0, 7),
(2, 'LAI-001', 'Lait en poudre', 'kg', 1, 0, 0.00, 0, 7),
(3, 'ORD-001', 'Ordinateur portable', 'pièce', 2, 0, 0.00, 0, 30);

-- 7. Fournisseurs
INSERT INTO fournisseur (id_fournisseur, nom, email, telephone, delai_retour_jours) VALUES
(1, 'Fournisseur A', 'contact@a.com', '0340000001', 15),
(2, 'Fournisseur B', 'contact@b.com', '0340000002', 10),
(3, 'Fournisseur C', 'contact@c.com', '0340000003', 20);

