-- Une demande de régularisation vient d'un surplus qu'on décide de garder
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