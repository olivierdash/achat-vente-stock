-- 1. Créer le département racine (s'il n'existe pas)
INSERT INTO departement (titre) VALUES ('Direction Générale');

-- 2. Créer un utilisateur DG (mot de passe = "password123")
INSERT INTO utilisateur (nom, email, mot_de_passe, id_role, id_departement, actif) 
VALUES (
    'DG Test', 
    'dg@test.com', 
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 
    4, 
    2, 
    1
);