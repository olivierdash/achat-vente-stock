

CREATE TABLE roles (
    id_role INT AUTO_INCREMENT PRIMARY KEY,
    libelle VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE departement (
    id_departement        INT AUTO_INCREMENT PRIMARY KEY,
    titre                 VARCHAR(255) NOT NULL,
    id_departement_parent INT NULL,   -- NULL pour le département le plus haut
    id_manager            INT NULL,   -- la clé étrangère est ajoutée plus bas
    CONSTRAINT fk_departement_parent
        FOREIGN KEY (id_departement_parent) REFERENCES departement(id_departement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE utilisateur (
    id_utilisateur INT AUTO_INCREMENT PRIMARY KEY,
    nom            VARCHAR(255) NOT NULL,
    email          VARCHAR(255) NOT NULL UNIQUE,
    mot_de_passe   VARCHAR(255) NOT NULL,
    id_role        INT NOT NULL,
    id_departement INT NOT NULL,
    CONSTRAINT fk_utilisateur_role
        FOREIGN KEY (id_role) REFERENCES roles(id_role),
    CONSTRAINT fk_utilisateur_departement
        FOREIGN KEY (id_departement) REFERENCES departement(id_departement)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- departement et utilisateur se référencent l'un l'autre : 
-- on ajoute le lien manager après la création des deux tables.
ALTER TABLE departement
    ADD CONSTRAINT fk_departement_manager
    FOREIGN KEY (id_manager) REFERENCES utilisateur(id_utilisateur);

INSERT INTO roles (libelle) VALUES
    ('EMPLOYE'), ('ACHAT'), ('FINANCE'), ('DG'), ('MAGASINIER');CREATE TABLE parametre (
    cle         VARCHAR(50) PRIMARY KEY,
    valeur      VARCHAR(100) NOT NULL,
    description VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO parametre (cle, valeur, description) VALUES
    ('SEUIL_DIRECTION', '1000000',  'Au-dessus (Ar), la direction du demandeur valide aussi'),
    ('SEUIL_DG',        '10000000', 'Au-dessus (Ar), la Direction générale valide aussi');

INSERT INTO parametre (cle, valeur, description) VALUES
    ('SEUIL_ECART_PCT',     '1',      'Écart de prix maximal (%) pour qu''une offre soit candidate'),
    ('SEUIL_ECART_MONTANT', '500000', 'Écart de prix maximal (Ar) pour qu''une offre soit candidate');CREATE TABLE categorie_produit (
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
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;CREATE TABLE statut_demande_achat (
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
GROUP BY p.id_proforma, p.id_demande_achat, p.id_fournisseur;CREATE TABLE bon_commande (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;INSERT INTO
    parametre (cle, valeur, description)
VALUES('PAIEMENT_PARTIEL_AUTORISE','0','1 = on peut payer une facture avant la fin des réceptions de la commande');

CREATE TABLE facture (
    id_facture INT AUTO_INCREMENT PRIMARY KEY,
    reference_fournisseur VARCHAR(50) NOT NULL,
    -- numéro écrit sur la facture
    id_bc INT NOT NULL,
    id_fournisseur INT NOT NULL,
    date_facture DATE NOT NULL,
    date_reception DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_echeance DATE NOT NULL,
    -- date_facture + délai de paiement du BC
    statut ENUM(
        'SAISIE',
        'BLOQUEE',
        'VALIDEE',
        'PARTIELLEMENT_PAYEE',
        'PAYEE',
        'ANNULEE'
    ) NOT NULL DEFAULT 'SAISIE',
    motif_blocage TEXT NULL,
    id_saisi_par INT NOT NULL,
    FOREIGN KEY (id_bc) REFERENCES bon_commande(id_bc),
    FOREIGN KEY (id_fournisseur) REFERENCES fournisseur(id_fournisseur),
    FOREIGN KEY (id_saisi_par) REFERENCES utilisateur(id_utilisateur),
    UNIQUE (id_fournisseur, reference_fournisseur) -- la même facture ne s'enregistre qu'une fois
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE facture_ligne (
    id_facture_ligne INT AUTO_INCREMENT PRIMARY KEY,
    id_facture INT NOT NULL,
    id_br_ligne INT NOT NULL,
    -- à quelle réception cette ligne correspond
    quantite_facturee DECIMAL(12, 3) NOT NULL,
    prix_unitaire DECIMAL(15, 2) NOT NULL,
    -- prix écrit sur la facture du fournisseur
    FOREIGN KEY (id_facture) REFERENCES facture(id_facture) ON DELETE CASCADE,
    FOREIGN KEY (id_br_ligne) REFERENCES bon_reception_ligne(id_br_ligne),
    UNIQUE (id_facture, id_br_ligne),
    CONSTRAINT ck_fl CHECK (
        quantite_facturee > 0
        AND prix_unitaire > 0
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE paiement (
    id_paiement INT AUTO_INCREMENT PRIMARY KEY,
    id_facture INT NOT NULL,
    montant DECIMAL(15, 2) NOT NULL,
    date_paiement DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    mode ENUM('VIREMENT', 'CHEQUE', 'ESPECES', 'MOBILE_MONEY') NOT NULL,
    reference VARCHAR(50) NULL,
    -- n° du virement, du chèque...
    id_payeur INT NOT NULL,
    FOREIGN KEY (id_facture) REFERENCES facture(id_facture),
    FOREIGN KEY (id_payeur) REFERENCES utilisateur(id_utilisateur),
    CONSTRAINT ck_paiement CHECK (montant > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE reclamation (
    id_reclamation INT AUTO_INCREMENT PRIMARY KEY,
    id_bc_ligne INT NOT NULL,
    -- clic sur le n° de commande puis de ligne
    type ENUM('DETERIORATION', 'MAUVAISE_QUALITE', 'AUTRE') NOT NULL,
    commentaire TEXT NOT NULL,
    quantite_concernee DECIMAL(12, 3) NULL,
    statut ENUM('OUVERTE', 'EN_COURS', 'RESOLUE', 'REJETEE') NOT NULL DEFAULT 'OUVERTE',
    id_auteur INT NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    resolution TEXT NULL,
    date_resolution DATETIME NULL,
    FOREIGN KEY (id_bc_ligne) REFERENCES bon_commande_ligne(id_bc_ligne),
    FOREIGN KEY (id_auteur) REFERENCES utilisateur(id_utilisateur)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Quantité qu'on peut facturer par ligne de BR (voir la correction du point 4)
CREATE VIEW v_br_ligne_facturable AS
SELECT
    brl.id_br_ligne,
    brl.id_bc_ligne,
    brl.quantite_acceptee + COALESCE(
        (
            SELECT
                SUM(lq.quantite)
            FROM
                lot_quarantaine lq
            WHERE
                lq.id_br_ligne = brl.id_br_ligne
                AND lq.statut = 'REMIS_EN_STOCK'
        ),
        0
    ) AS quantite_facturable
FROM
    bon_reception_ligne brl
    JOIN bon_reception br ON br.id_br = brl.id_br
WHERE
    br.statut = 'VALIDE';

-- Total, payé et reste à payer de chaque facture
CREATE VIEW v_facture_solde AS
SELECT
    f.id_facture,
    COALESCE(
        (
            SELECT
                SUM(fl.quantite_facturee * fl.prix_unitaire)
            FROM
                facture_ligne fl
            WHERE
                fl.id_facture = f.id_facture
        ),
        0
    ) AS montant_total,
    COALESCE(
        (
            SELECT
                SUM(p.montant)
            FROM
                paiement p
            WHERE
                p.id_facture = f.id_facture
        ),
        0
    ) AS montant_paye,
    COALESCE(
        (
            SELECT
                SUM(fl.quantite_facturee * fl.prix_unitaire)
            FROM
                facture_ligne fl
            WHERE
                fl.id_facture = f.id_facture
        ),
        0
    ) - COALESCE(
        (
            SELECT
                SUM(p.montant)
            FROM
                paiement p
            WHERE
                p.id_facture = f.id_facture
        ),
        0
    ) AS reste_a_payer
FROM
    facture f;INSERT INTO parametre (cle, valeur, description) VALUES
    ('DELAI_VALIDATION_URGENTE_H', '24',  'Délai de réponse d''un validateur, demande urgente (heures)'),
    ('DELAI_VALIDATION_NORMALE_H', '120', 'Délai de réponse d''un validateur, demande normale (heures)'),
    ('MAX_RELANCES',               '2',   'Nombre de relances du reliquat avant décision obligatoire');

CREATE TABLE notification (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    id_destinataire INT NOT NULL,
    type            ENUM('RAPPEL','ESCALADE','A_VALIDER','INFO') NOT NULL,
    message         VARCHAR(255) NOT NULL,
    type_cible      VARCHAR(30) NULL,          -- ex. ETAPE_VALIDATION, BON_RETOUR
    id_cible        INT NULL,                  -- pour ouvrir le bon écran
    est_lu          BOOLEAN NOT NULL DEFAULT FALSE,
    date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_destinataire) REFERENCES utilisateur(id_utilisateur),
    INDEX idx_notif_dest (id_destinataire, est_lu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE audit_log (
    id_audit       INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NULL,                   -- NULL = action du système (la commande automatique)
    action         VARCHAR(50) NOT NULL,       -- RAPPEL_ENVOYE, ESCALADE, VALIDATION, PAIEMENT...
    type_cible     VARCHAR(30) NOT NULL,
    id_cible       INT NOT NULL,
    details        JSON NULL,
    date_action    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur),
    INDEX idx_audit_cible (type_cible, id_cible)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE execution_tache (
    id_execution  INT AUTO_INCREMENT PRIMARY KEY,
    date_debut    DATETIME NOT NULL,
    date_fin      DATETIME NULL,
    nb_rappels    INT NOT NULL DEFAULT 0,
    nb_escalades  INT NOT NULL DEFAULT 0,
    nb_erreurs    INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;-- Une demande de régularisation vient d'un surplus qu'on décide de garder
ALTER TABLE
    demande_achat
ADD
    COLUMN id_retour_origine INT NULL,
ADD
    CONSTRAINT fk_demande_retour FOREIGN KEY (id_retour_origine) REFERENCES bon_retour(id_retour);

CREATE TABLE surplus_conserve (
    id_surplus INT AUTO_INCREMENT PRIMARY KEY,
    id_retour INT NOT NULL,
    id_br_ligne INT NOT NULL,
    id_demande_achat INT NOT NULL,
    quantite DECIMAL(12, 3) NOT NULL,
    statut ENUM('EN_VALIDATION', 'CONFIRME', 'REJETE') NOT NULL DEFAULT 'EN_VALIDATION',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_decision DATETIME NULL,
    FOREIGN KEY (id_retour) REFERENCES bon_retour(id_retour),
    FOREIGN KEY (id_br_ligne) REFERENCES bon_reception_ligne(id_br_ligne),
    FOREIGN KEY (id_demande_achat) REFERENCES demande_achat(id_demande_achat),
    CONSTRAINT ck_surplus CHECK (quantite > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Le surplus conservé et confirmé devient facturable, comme la quarantaine remise en stock
CREATE
OR REPLACE VIEW v_br_ligne_facturable AS
SELECT
    brl.id_br_ligne,
    brl.id_bc_ligne,
    brl.quantite_acceptee + COALESCE(
        (
            SELECT
                SUM(lq.quantite)
            FROM
                lot_quarantaine lq
            WHERE
                lq.id_br_ligne = brl.id_br_ligne
                AND lq.statut = 'REMIS_EN_STOCK'
        ),
        0
    ) + COALESCE(
        (
            SELECT
                SUM(sc.quantite)
            FROM
                surplus_conserve sc
            WHERE
                sc.id_br_ligne = brl.id_br_ligne
                AND sc.statut = 'CONFIRME'
        ),
        0
    ) AS quantite_facturable
FROM
    bon_reception_ligne brl
    JOIN bon_reception br ON br.id_br = brl.id_br
WHERE
    br.statut = 'VALIDE';

CREATE TABLE reservation (
    id_reservation INT AUTO_INCREMENT PRIMARY KEY,
    id_produit INT NOT NULL,
    quantite DECIMAL(12, 3) NOT NULL,
    id_demandeur INT NOT NULL,
    id_departement INT NOT NULL,
    motif VARCHAR(255) NULL,
    statut ENUM('ACTIVE', 'CONSOMMEE', 'LIBEREE') NOT NULL DEFAULT 'ACTIVE',
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_sortie DATETIME NULL,
    FOREIGN KEY (id_produit) REFERENCES produit(id_produit),
    FOREIGN KEY (id_demandeur) REFERENCES utilisateur(id_utilisateur),
    FOREIGN KEY (id_departement) REFERENCES departement(id_departement),
    CONSTRAINT ck_reservation CHECK (quantite > 0)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Le réservé est une partie du disponible : il ne peut pas le dépasser
ALTER TABLE
    stock
ADD
    CONSTRAINT ck_stock_reserve CHECK (reserve <= disponible);