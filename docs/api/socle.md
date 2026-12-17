# API — module Socle (extraits utilisés par la demande)

Préfixe : `/api/v1`. Les réponses suivent le format commun `{ "ok": true, "data": ... }`.

## Lister les produits

`GET /api/v1/produits`

`GET /api/v1/produits?id_departement=2`

- Sans filtre : tous les produits actifs.
- Avec `id_departement` : uniquement les produits dont la catégorie est autorisée
  pour ce département (`categorie_departement`).
- Chaque produit expose ses compteurs de stock.

Réponse :

```json
{
  "ok": true,
  "data": [
    {
      "id_produit": 1,
      "code": "SUCRE",
      "nom": "Sucre",
      "unite": "tonne",
      "id_categorie": 1,
      "categorie": "Matières premières",
      "surplus_autorise": true,
      "perissable": false,
      "stock": {
        "disponible": "30.000",
        "reserve": "5.000",
        "en_route": "40.000",
        "quarantaine": "0.000",
        "a_retourner": "0.000",
        "utilisable": "65.000"
      }
    }
  ]
}
```

## Lister les utilisateurs

`GET /api/v1/utilisateurs`

Endpoint temporaire de démonstration, utilisé par le formulaire tant que
l'authentification n'est pas branchée. Il ne renvoie jamais le mot de passe.

```json
{
  "ok": true,
  "data": [
    {
      "id_utilisateur": 3,
      "nom": "Jean",
      "email": "jean@example.test",
      "id_role": 1,
      "role": "EMPLOYE",
      "id_departement": 2,
      "departement": "Atelier"
    }
  ]
}
```

## Ping

`GET /api/v1/ping` → `{ "ok": true, "data": "pong" }`
