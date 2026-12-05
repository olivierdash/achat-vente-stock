CREATE TABLE parametre (
    cle         VARCHAR(50) PRIMARY KEY,
    valeur      VARCHAR(100) NOT NULL,
    description VARCHAR(255)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO parametre (cle, valeur, description) VALUES
    ('SEUIL_DIRECTION', '1000000',  'Au-dessus (Ar), la direction du demandeur valide aussi'),
    ('SEUIL_DG',        '10000000', 'Au-dessus (Ar), la Direction générale valide aussi');

INSERT INTO parametre (cle, valeur, description) VALUES
    ('SEUIL_ECART_PCT',     '1',      'Écart de prix maximal (%) pour qu''une offre soit candidate'),
    ('SEUIL_ECART_MONTANT', '500000', 'Écart de prix maximal (Ar) pour qu''une offre soit candidate');