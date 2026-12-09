
-- =====================================================
-- Ajouts du socle (integration/schema-socle)
-- =====================================================

-- Un compte désactivé garde son historique mais ne peut plus se connecter
ALTER TABLE utilisateur
    ADD COLUMN actif BOOLEAN NOT NULL DEFAULT TRUE;


-- Dernier numéro attribué par type de document et par année (voir NumeroService)
CREATE TABLE sequence_reference (
    type_reference VARCHAR(10) NOT NULL,
    annee          SMALLINT NOT NULL,
    dernier_numero INT NOT NULL DEFAULT 0,
    PRIMARY KEY (type_reference, annee)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;