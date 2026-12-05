INSERT INTO
    parametre (cle, valeur, description)
VALUES
    (
        'PAIEMENT_PARTIEL_AUTORISE',
        '0',
        '1 = on peut payer une facture avant la fin des réceptions de la commande'
    );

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
    facture f;