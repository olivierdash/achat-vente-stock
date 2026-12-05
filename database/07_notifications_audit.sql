INSERT INTO parametre (cle, valeur, description) VALUES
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;