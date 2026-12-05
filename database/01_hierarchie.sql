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
    ('EMPLOYE'), ('ACHAT'), ('FINANCE'), ('DG'), ('MAGASINIER');