# API Stock

Toutes les routes exigent un jeton JWT. Les routes de consultation du stock sont
réservées aux rôles `ACHAT`, `DG` et `MAGASINIER`.

## Consulter le stock

| Méthode | Adresse | Rôle |
|---|---|---|
| GET | `/api/v1/stock` | Liste des produits avec leurs compteurs |
| GET | `/api/v1/stock/{idProduit}` | Détail d’un produit et de ses compteurs |
| GET | `/api/v1/mouvements-stock?id_produit={id}` | Journal filtrable par produit et période |

Les filtres de période du journal sont `date_debut=AAAA-MM-JJ` et
`date_fin=AAAA-MM-JJ`. Les compteurs retournés sont `disponible`, `reserve`,
`en_route`, `quarantaine`, `a_retourner` et `utilisable`.

## Quarantaine

`GET /api/v1/quarantaine` retourne les lots encore `EN_COURS`.

`POST /api/v1/quarantaine/{id}/sortir`

Entrée :

```json
{
  "decision": "REMIS_EN_STOCK",
  "commentaire": null
}
```

Les décisions possibles sont `REMIS_EN_STOCK`, `RETOURNE` et `REBUT`.
Un commentaire non vide est obligatoire pour `REBUT`. Tout utilisateur
authentifié peut consulter la liste, mais seul un `MAGASINIER` ou la personne
désignée par l’escalade peut traiter un lot.

La remise en stock contrôle la tolérance de la ligne de commande, transfère le
lot quarantiné vers le disponible et solde la part correspondante du compteur
en route. Un retour transfère la quantité vers `A_RETOURNER` et crée un bon de
retour qualité. Un rebut retire la quantité du système et journalise la perte
au prix unitaire du bon de commande. La décision et les opérations associées
sont atomiques.

## Réclamations

| Méthode | Adresse | Rôle |
|---|---|---|
| GET | `/api/v1/reclamations` | Liste des réclamations avec commande et produit |
| POST | `/api/v1/reclamations` | Crée une réclamation pour une ligne de BC |
| PATCH | `/api/v1/reclamations/{id}` | Change le statut et renseigne la résolution |

Création :

```json
{
  "id_bc_ligne": 2,
  "type": "DETERIORATION",
  "commentaire": "Huit sacs déchirés",
  "quantite": "8.000"
}
```

Les types possibles sont `DETERIORATION`, `MAUVAISE_QUALITE` et `AUTRE`.
La quantité concernée est facultative. Une réclamation est créée au statut
`OUVERTE`. Les statuts disponibles sont `OUVERTE`, `EN_COURS`, `RESOLUE` et
`REJETEE`; les créations et changements de statut sont audités.
