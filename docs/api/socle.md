# API - Module Socle (Olivier)

Toutes les routes sont préfixées par `/api/v1`.

## Authentification
- `POST /auth/connexion` (public) : `{ email, mot_de_passe }` -> `{ jeton, utilisateur }`
- `GET /auth/moi` (auth) -> `utilisateur`

## Catalogue (Lecture : auth / Écriture : ACHAT)
- `GET /categories` -> liste
- `POST /categories` (ACHAT) : `{ nom, seuil_ecart_pct?, seuil_ecart_montant? }`
- `GET /produits` -> liste
- `POST /produits` (ACHAT) : `{ code, nom, unite, id_categorie, tolerance_pct, ... }`
- `GET /fournisseurs` -> liste
- `POST /fournisseurs` (ACHAT) : `{ nom, delai_retour_jours, ... }`

## Administration (DG)
- `GET /departements`, `POST /departements`, `PUT /departements/{id}`
- `GET /utilisateurs`, `POST /utilisateurs`, `POST /utilisateurs/{id}/desactiver`
- `GET /parametres`, `PUT /parametres/{cle}`
