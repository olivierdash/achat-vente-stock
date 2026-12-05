CREATE TABLE bon_commande (
    id_bc                INT AUTO_INCREMENT PRIMARY KEY,
    reference            VARCHAR(30) NOT NULL UNIQUE,       -- ex. BC-2026-0001
    id_demande_achat     INT NOT NULL UNIQUE,               -- un BC par demande
    id_fournisseur       INT NOT NULL,
    id_emetteur          INT NOT NULL,
    date_emission        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delai_paiement_jours INT NOT NULL,                      -- copié du proforma choisi
    statut ENUM('EMIS','PARTIELLEMENT_RECU','RECU','CLOTURE','ANNULE') NOT NULL DEFAULT 'EMIS',
    FOREIGN KEY (id_demande_achat) REFERENCES demande_achat(id_demande_achat),
    FOREIGN KEY (id_fournisseur)   REFERENCES fournisseur(id_fournisseur),
    FOREIGN KEY (id_emetteur)      REFERENCES utilisateur(id_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bon_commande_ligne (
    id_bc_ligne               INT AUTO_INCREMENT PRIMARY KEY,
    id_bc                     INT NOT NULL,
    id_produit                INT NOT NULL,
    quantite_commandee        DECIMAL(12,3) NOT NULL,
    prix_unitaire             DECIMAL(15,2) NOT NULL,        -- copié du proforma choisi
    quantite_acceptee_cumulee DECIMAL(12,3) NOT NULL DEFAULT 0,
    date_promise              DATE NOT NULL,                 -- livraison promise (relancée si reliquat)
    nb_relances               INT NOT NULL DEFAULT 0,
    rappel_reliquat_envoye    BOOLEAN NOT NULL DEFAULT FALSE,
    id_escalade_vers          INT NULL,
    date_escalade             DATETIME NULL,
    statut_ligne ENUM('OUVERTE','CLOTUREE','ANNULEE') NOT NULL DEFAULT 'OUVERTE',
    FOREIGN KEY (id_bc)             REFERENCES bon_commande(id_bc) ON DELETE CASCADE,
    FOREIGN KEY (id_produit)        REFERENCES produit(id_produit),
    FOREIGN KEY (id_escalade_vers)  REFERENCES utilisateur(id_utilisateur),
    UNIQUE (id_bc, id_produit),
    CONSTRAINT ck_bcl CHECK (quantite_commandee > 0 AND prix_unitaire > 0
                         AND quantite_acceptee_cumulee >= 0 AND nb_relances >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- BL : ce que le FOURNISSEUR annonce (saisi chez nous)
CREATE TABLE bon_livraison (
    id_bl                  INT AUTO_INCREMENT PRIMARY KEY,
    id_bc                  INT NOT NULL,
    reference_fournisseur  VARCHAR(50) NOT NULL,
    date_livraison         DATE NOT NULL,
    id_saisi_par           INT NOT NULL,
    date_saisie            DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_bc)        REFERENCES bon_commande(id_bc),
    FOREIGN KEY (id_saisi_par) REFERENCES utilisateur(id_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bon_livraison_ligne (
    id_bl_ligne       INT AUTO_INCREMENT PRIMARY KEY,
    id_bl             INT NOT NULL,
    id_bc_ligne       INT NOT NULL,
    quantite_annoncee DECIMAL(12,3) NOT NULL,
    FOREIGN KEY (id_bl)       REFERENCES bon_livraison(id_bl) ON DELETE CASCADE,
    FOREIGN KEY (id_bc_ligne) REFERENCES bon_commande_ligne(id_bc_ligne),
    UNIQUE (id_bl, id_bc_ligne),
    CONSTRAINT ck_bll CHECK (quantite_annoncee >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- BR : ce que NOUS avons compté et contrôlé
CREATE TABLE bon_reception (
    id_br           INT AUTO_INCREMENT PRIMARY KEY,
    reference       VARCHAR(30) NOT NULL UNIQUE,
    id_bl           INT NOT NULL UNIQUE,                    -- un BR par BL
    id_magasinier   INT NOT NULL,
    date_reception  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    statut ENUM('BROUILLON','VALIDE') NOT NULL DEFAULT 'BROUILLON',
    FOREIGN KEY (id_bl)         REFERENCES bon_livraison(id_bl),
    FOREIGN KEY (id_magasinier) REFERENCES utilisateur(id_utilisateur)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bon_reception_ligne (
    id_br_ligne              INT AUTO_INCREMENT PRIMARY KEY,
    id_br                    INT NOT NULL,
    id_bc_ligne              INT NOT NULL,
    quantite_recue           DECIMAL(12,3) NOT NULL,
    quantite_acceptee        DECIMAL(12,3) NOT NULL DEFAULT 0,
    quantite_quarantaine     DECIMAL(12,3) NOT NULL DEFAULT 0,
    quantite_refusee_qualite DECIMAL(12,3) NOT NULL DEFAULT 0,
    quantite_refusee_surplus DECIMAL(12,3) NOT NULL DEFAULT 0,
    date_peremption          DATE NULL,
    commentaire              TEXT NULL,
    FOREIGN KEY (id_br)       REFERENCES bon_reception(id_br) ON DELETE CASCADE,
    FOREIGN KEY (id_bc_ligne) REFERENCES bon_commande_ligne(id_bc_ligne),
    UNIQUE (id_br, id_bc_ligne),
    -- tout ce qui est reçu a une destination, rien ne se perd
    CONSTRAINT ck_brl_somme CHECK (quantite_recue = quantite_acceptee + quantite_quarantaine
                                   + quantite_refusee_qualite + quantite_refusee_surplus),
    CONSTRAINT ck_brl_pos CHECK (quantite_recue >= 0 AND quantite_acceptee >= 0
                                 AND quantite_quarantaine >= 0
                                 AND quantite_refusee_qualite >= 0
                                 AND quantite_refusee_surplus >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE bon_retour (
    id_retour               INT AUTO_INCREMENT PRIMARY KEY,
    reference               VARCHAR(30) NOT NULL UNIQUE,
    id_br_ligne             INT NOT NULL,
    id_fournisseur          INT NOT NULL,
    quantite                DECIMAL(12,3) NOT NULL,
    motif ENUM('SURPLUS','QUALITE','AUTRE') NOT NULL,
    statut ENUM('PROPOSE','ACCEPTE','CLOTURE','REFUSE') NOT NULL DEFAULT 'PROPOSE',
    date_creation           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_limite             DATE NOT NULL,        -- réception + délai de retour du fournisseur
    date_enlevement_prevue  DATE NULL,
    rappel_envoye           BOOLEAN NOT NULL DEFAULT FALSE,
    id_escalade_vers        INT NULL,
    date_escalade           DATETIME NULL,
    id_confirme_par         INT NULL,             -- magasinier qui confirme l'enlèvement
    date_cloture            DATETIME NULL,
    commentaire             TEXT NULL,
    FOREIGN KEY (id_br_ligne)      REFERENCES bon_reception_ligne(id_br_ligne),
    FOREIGN KEY (id_fournisseur)   REFERENCES fournisseur(id_fournisseur),
    FOREIGN KEY (id_escalade_vers) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_confirme_par)  REFERENCES utilisateur(id_utilisateur),
    CONSTRAINT ck_retour CHECK (quantite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE lot_quarantaine (
    id_lot            INT AUTO_INCREMENT PRIMARY KEY,
    id_br_ligne       INT NOT NULL,
    id_produit        INT NOT NULL,
    quantite          DECIMAL(12,3) NOT NULL,
    date_entree       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_limite       DATE NOT NULL,        -- entrée + durée max (ou péremption si plus tôt)
    rappel_envoye     BOOLEAN NOT NULL DEFAULT FALSE,
    id_escalade_vers  INT NULL,
    date_escalade     DATETIME NULL,
    statut ENUM('EN_COURS','REMIS_EN_STOCK','RETOURNE','REBUT') NOT NULL DEFAULT 'EN_COURS',
    id_decideur       INT NULL,
    date_sortie       DATETIME NULL,
    commentaire       TEXT NULL,
    FOREIGN KEY (id_br_ligne)      REFERENCES bon_reception_ligne(id_br_ligne),
    FOREIGN KEY (id_produit)       REFERENCES produit(id_produit),
    FOREIGN KEY (id_escalade_vers) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_decideur)      REFERENCES utilisateur(id_utilisateur),
    CONSTRAINT ck_lot CHECK (quantite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Compteurs de stock (entrepôt unique) : une ligne par produit
CREATE TABLE stock (
    id_produit   INT PRIMARY KEY,
    disponible   DECIMAL(12,3) NOT NULL DEFAULT 0,
    reserve      DECIMAL(12,3) NOT NULL DEFAULT 0,
    en_route     DECIMAL(12,3) NOT NULL DEFAULT 0,
    quarantaine  DECIMAL(12,3) NOT NULL DEFAULT 0,
    a_retourner  DECIMAL(12,3) NOT NULL DEFAULT 0,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit),
    CONSTRAINT ck_stock CHECK (disponible >= 0 AND reserve >= 0 AND en_route >= 0
                               AND quarantaine >= 0 AND a_retourner >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Journal : chaque ligne = un déplacement d'un compteur vers un autre
CREATE TABLE mouvement_stock (
    id_mouvement    INT AUTO_INCREMENT PRIMARY KEY,
    id_produit      INT NOT NULL,
    compteur_source ENUM('DISPONIBLE','RESERVE','EN_ROUTE','QUARANTAINE','A_RETOURNER') NULL, -- NULL = vient de l'extérieur
    compteur_cible  ENUM('DISPONIBLE','RESERVE','EN_ROUTE','QUARANTAINE','A_RETOURNER') NULL, -- NULL = sort du système
    quantite        DECIMAL(12,3) NOT NULL,
    type_document   VARCHAR(30) NOT NULL,     -- BC, BR, RETOUR, QUARANTAINE, REBUT...
    id_document     INT NOT NULL,
    id_utilisateur  INT NOT NULL,
    date_mouvement  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_produit)     REFERENCES produit(id_produit),
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    CONSTRAINT ck_mvt CHECK (quantite > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;