CREATE TABLE categorie_produit (
    id_categorie INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL UNIQUE,
    seuil_ecart_pct DECIMAL(5, 2) NULL,
    -- NULL = on utilise la valeur globale
    seuil_ecart_montant DECIMAL(15, 2) NULL,
    -- NULL = on utilise la valeur globale
    CONSTRAINT ck_categorie_seuils CHECK (
        (
            seuil_ecart_pct IS NULL
            OR seuil_ecart_pct >= 0
        )
        AND (
            seuil_ecart_montant IS NULL
            OR seuil_ecart_montant >= 0
        )
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Quels départements ont le droit de demander quelles catégories
CREATE TABLE categorie_departement (
    id_categorie INT NOT NULL,
    id_departement INT NOT NULL,
    PRIMARY KEY (id_categorie, id_departement),
    FOREIGN KEY (id_categorie) REFERENCES categorie_produit(id_categorie),
    FOREIGN KEY (id_departement) REFERENCES departement(id_departement)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE produit (
    id_produit INT AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(30) NOT NULL UNIQUE,
    nom VARCHAR(150) NOT NULL,
    unite VARCHAR(20) NOT NULL,
    -- tonne, litre, pièce...
    id_categorie INT NOT NULL,
    surplus_autorise BOOLEAN NOT NULL DEFAULT FALSE,
    tolerance_pct DECIMAL(5, 2) NOT NULL DEFAULT 0,
    perissable BOOLEAN NOT NULL DEFAULT FALSE,
    duree_max_quarantaine_jours INT NOT NULL DEFAULT 7,
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    FOREIGN KEY (id_categorie) REFERENCES categorie_produit(id_categorie),
    CONSTRAINT ck_produit_tolerance CHECK (tolerance_pct >= 0),
    CONSTRAINT ck_produit_quarantaine CHECK (duree_max_quarantaine_jours > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE fournisseur (
    id_fournisseur INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    email VARCHAR(255),
    telephone VARCHAR(30),
    delai_retour_jours INT NOT NULL DEFAULT 15,
    -- durée pendant laquelle il accepte les retours
    actif BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT ck_fournisseur_retour CHECK (delai_retour_jours > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;