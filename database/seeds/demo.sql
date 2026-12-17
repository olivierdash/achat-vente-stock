-- ---------------------------------------------------------------------------
-- Données de démonstration pour le module Demande.
--
-- À exécuter APRÈS database/schema_achat.sql :
--   mysql -u root achat < database/schema_achat.sql
--   mysql -u root achat < database/seeds/demo.sql
--
-- Mot de passe commun : demo1234 (haché avec password_hash, coût 12).
-- Le script est rejouable : les INSERT utilisent des identifiants fixes et
-- INSERT IGNORE.
-- ---------------------------------------------------------------------------

INSERT IGNORE INTO departement (id_departement, titre, id_departement_parent, id_manager) VALUES
    (1, 'Production', NULL, NULL),
    (2, 'Atelier', 1, NULL),
    (3, 'Informatique', NULL, NULL);

INSERT IGNORE INTO utilisateur (id_utilisateur, nom, email, mot_de_passe, id_role, id_departement) VALUES
    (1, 'Rasoa', 'rasoa@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 4, 1),
    (2, 'Rakoto', 'rakoto@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 1, 2),
    (3, 'Jean', 'jean@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 1, 2),
    (4, 'Finance1', 'finance@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 3, 1),
    (5, 'DG1', 'dg@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 4, 1),
    (6, 'Achat1', 'achat@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 2, 1),
    (7, 'Magasinier1', 'magasinier@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 5, 1),
    (8, 'Informaticien', 'info@example.test', '$2y$12$qhGHfbgeea5G0rKEZGtnUue3iG.EIxqLEZtulQPPnq.skb2c9tYV6', 1, 3);

UPDATE departement SET id_manager = 1 WHERE id_departement = 1;
UPDATE departement SET id_manager = 2 WHERE id_departement = 2;

INSERT IGNORE INTO categorie_produit (id_categorie, nom, seuil_ecart_pct, seuil_ecart_montant) VALUES
    (1, 'Matières premières', NULL, NULL),
    (2, 'Informatique', NULL, NULL);

INSERT IGNORE INTO categorie_departement (id_categorie, id_departement) VALUES
    (1, 1),
    (1, 2),
    (2, 3);

INSERT IGNORE INTO produit
    (id_produit, code, nom, unite, id_categorie, surplus_autorise, tolerance_pct, perissable, duree_max_quarantaine_jours, actif)
VALUES
    (1, 'SUCRE', 'Sucre', 'tonne', 1, TRUE, 20.00, FALSE, 7, TRUE),
    (2, 'LAIT', 'Lait', 'litre', 1, TRUE, 10.00, TRUE, 3, TRUE),
    (3, 'PC', 'Ordinateur', 'pièce', 2, FALSE, 0.00, FALSE, 7, TRUE);

INSERT IGNORE INTO stock (id_produit, disponible, reserve, en_route, quarantaine, a_retourner) VALUES
    (1, 30.000, 5.000, 40.000, 0.000, 0.000),
    (2, 0.000, 0.000, 0.000, 0.000, 0.000),
    (3, 0.000, 0.000, 0.000, 0.000, 0.000);
