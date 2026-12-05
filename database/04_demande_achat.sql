CREATE TABLE statut_demande_achat (
    id_statut INT AUTO_INCREMENT PRIMARY KEY,
    libelle   VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO statut_demande_achat (libelle) VALUES
    ('BROUILLON'), ('EN_COMPARAISON'), ('EN_VALIDATION'),
    ('VALIDEE'), ('REJETEE'), ('COMMANDEE'), ('CLOTUREE'), ('ANNULEE');

CREATE TABLE demande_achat (
    id_demande_achat      INT AUTO_INCREMENT PRIMARY KEY,
    reference             VARCHAR(30) NOT NULL UNIQUE,      -- ex. DA-2026-0001
    id_demandeur          INT NOT NULL,
    id_departement        INT NOT NULL,                     -- département du demandeur AU JOUR de la demande
    date_creation         DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_souhaitee        DATE NULL,
    priorite              ENUM('NORMALE','URGENTE') NOT NULL DEFAULT 'NORMALE',
    motif                 TEXT,
    id_statut             INT NOT NULL,
    id_proforma_choisi    INT NULL,                         -- lien ajouté plus bas
    derogation            BOOLEAN NOT NULL DEFAULT FALSE,   -- choisi sans être le moins cher
    commentaire_choix     TEXT NULL,                        -- explication affichée à la DG
    FOREIGN KEY (id_demandeur)   REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_departement) REFERENCES departement(id_departement),
    FOREIGN KEY (id_statut)      REFERENCES statut_demande_achat(id_statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE demande_achat_ligne (
    id_ligne          INT AUTO_INCREMENT PRIMARY KEY,
    id_demande_achat  INT NOT NULL,
    id_produit        INT NOT NULL,
    quantite_besoin   DECIMAL(12,3) NOT NULL,   -- ce que le demandeur veut
    quantite_a_acheter DECIMAL(12,3) NOT NULL,  -- résultat de la formule du stock utilisable
    FOREIGN KEY (id_demande_achat) REFERENCES demande_achat(id_demande_achat) ON DELETE CASCADE,
    FOREIGN KEY (id_produit)       REFERENCES produit(id_produit),
    UNIQUE (id_demande_achat, id_produit),
    CONSTRAINT ck_ligne_quantites CHECK (quantite_besoin > 0 AND quantite_a_acheter >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE proforma (
    id_proforma            INT AUTO_INCREMENT PRIMARY KEY,
    id_demande_achat       INT NOT NULL,
    id_fournisseur         INT NOT NULL,
    delai_livraison_jours  INT NOT NULL,
    delai_paiement_jours   INT NOT NULL,
    date_saisie            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_demande_achat) REFERENCES demande_achat(id_demande_achat) ON DELETE CASCADE,
    FOREIGN KEY (id_fournisseur)   REFERENCES fournisseur(id_fournisseur),
    UNIQUE (id_demande_achat, id_fournisseur),   -- un fournisseur ne compte qu'une fois
    CONSTRAINT ck_proforma_delais CHECK (delai_livraison_jours >= 0 AND delai_paiement_jours >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE proforma_ligne (
    id_proforma_ligne INT AUTO_INCREMENT PRIMARY KEY,
    id_proforma       INT NOT NULL,
    id_ligne          INT NOT NULL,
    prix_unitaire     DECIMAL(15,2) NOT NULL,
    FOREIGN KEY (id_proforma) REFERENCES proforma(id_proforma) ON DELETE CASCADE,
    FOREIGN KEY (id_ligne)    REFERENCES demande_achat_ligne(id_ligne) ON DELETE CASCADE,
    UNIQUE (id_proforma, id_ligne),
    CONSTRAINT ck_proforma_prix CHECK (prix_unitaire > 0)   -- un prix à 0 est refusé
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- proforma référence demande_achat et inversement : le lien du choix s'ajoute après
ALTER TABLE demande_achat
    ADD CONSTRAINT fk_demande_proforma_choisi
    FOREIGN KEY (id_proforma_choisi) REFERENCES proforma(id_proforma);

CREATE TABLE etape_validation (
    id_etape              INT AUTO_INCREMENT PRIMARY KEY,
    id_demande_achat      INT NOT NULL,
    ordre                 INT NOT NULL,
    id_validateur_attendu INT NULL,   -- une personne précise (manager)...
    id_role_attendu       INT NULL,   -- ...ou n'importe qui ayant ce rôle (FINANCE, DG)
    id_validateur_reel    INT NULL,   -- qui a réellement décidé
    decision              ENUM('EN_ATTENTE','VALIDEE','REFUSEE') NOT NULL DEFAULT 'EN_ATTENTE',
    date_reception_etape  DATETIME NULL,   -- quand l'étape est devenue active (démarre le délai)
    rappel_envoye         BOOLEAN NOT NULL DEFAULT FALSE,
    id_escalade_vers      INT NULL,        -- supérieur alerté si le délai est dépassé
    date_escalade         DATETIME NULL,
    date_decision         DATETIME NULL,
    commentaire           TEXT NULL,
    FOREIGN KEY (id_demande_achat)      REFERENCES demande_achat(id_demande_achat) ON DELETE CASCADE,
    FOREIGN KEY (id_validateur_attendu) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_role_attendu)       REFERENCES roles(id_role),
    FOREIGN KEY (id_validateur_reel)    REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_escalade_vers)      REFERENCES utilisateur(id_utilisateur),
    UNIQUE (id_demande_achat, ordre),
    -- exactement un des deux : une personne OU un rôle
    CONSTRAINT ck_etape_cible CHECK ((id_validateur_attendu IS NULL) <> (id_role_attendu IS NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Total de chaque proforma, calculé à la volée
CREATE VIEW v_proforma_total AS
SELECT p.id_proforma,
       p.id_demande_achat,
       p.id_fournisseur,
       SUM(l.quantite_a_acheter * pl.prix_unitaire) AS montant_total
FROM proforma p
JOIN proforma_ligne pl       ON pl.id_proforma = p.id_proforma
JOIN demande_achat_ligne l   ON l.id_ligne = pl.id_ligne
GROUP BY p.id_proforma, p.id_demande_achat, p.id_fournisseur;