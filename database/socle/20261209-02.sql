-- Chaque produit doit avoir sa ligne de stock (voir socle/catalogue)

-- Rattrapage des produits déjà présents
INSERT INTO stock (id_produit)
SELECT id_produit FROM produit
WHERE id_produit NOT IN (SELECT id_produit FROM stock);

-- Création automatique pour les futurs produits
CREATE TRIGGER trg_produit_cree_stock
AFTER INSERT ON produit
FOR EACH ROW
INSERT INTO stock (id_produit) VALUES (NEW.id_produit);