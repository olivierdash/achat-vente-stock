# API — module Demande

Préfixe : `/api/v1`. Toutes les réponses suivent le format commun :

```json
{ "ok": true, "data": {} }
```

```json
{ "ok": false, "erreur": { "code": "CODE", "message": "Message en français" } }
```

> Tant que l'authentification (`AuthFilter`) n'est pas branchée, le demandeur est
> transmis dans le corps ou l'en-tête `X-Utilisateur-Id`. Cette source temporaire
> sera remplacée par l'utilisateur du jeton.

## Créer une demande d'achat

`POST /api/v1/demandes-achat`

- Rôle prévu : tout utilisateur authentifié.
- Statut créé : `BROUILLON`.
- La référence `DA-AAAA-NNNN` est générée par le serveur.
- Le département du demandeur est copié au moment de la création.
- Une ligne dont la quantité à acheter vaut `0` fait refuser toute la demande.
- Un produit ne peut apparaître qu'une fois dans la demande.
- La catégorie du produit doit être autorisée pour le département du demandeur.

Entrée :

```json
{
  "id_demandeur": 3,
  "date_souhaitee": "2026-12-20",
  "priorite": "NORMALE",
  "motif": "Réapprovisionnement atelier",
  "lignes": [
    { "id_produit": 1, "quantite_besoin": "100" }
  ]
}
```

Réponse `201` :

```json
{
  "ok": true,
  "data": {
    "id_demande_achat": 1,
    "reference": "DA-2026-0001",
    "id_demandeur": 3,
    "id_departement": 2,
    "date_creation": "2026-12-09 19:02:08",
    "date_souhaitee": "2026-12-20",
    "priorite": "NORMALE",
    "motif": "Réapprovisionnement atelier",
    "id_statut": 1,
    "statut": "BROUILLON",
    "derogation": false,
    "lignes": [
      {
        "id_ligne": 1,
        "id_demande_achat": 1,
        "id_produit": 1,
        "quantite_besoin": "100.000",
        "quantite_a_acheter": "75.000"
      }
    ]
  }
}
```

Erreurs métier fréquentes (`422`, `404`, `409`) :

| Code | Sens |
|---|---|
| `LIGNES_VIDES` | Aucune ligne fournie |
| `PRODUIT_EN_DOUBLE` | Le même produit apparaît deux fois |
| `PRODUIT_INTROUVABLE` | Produit inconnu |
| `DEPARTEMENT_NON_AUTORISE` | Catégorie non autorisée pour ce département |
| `QUANTITE_DEJA_EN_STOCK` | Le stock disponible couvre déjà le besoin |

## Lister les demandes

`GET /api/v1/demandes-achat?id_demandeur=3`

Le filtre `id_demandeur` est optionnel.

## Consulter une demande

`GET /api/v1/demandes-achat/{id}`

## Soumettre une demande

`POST /api/v1/demandes-achat/{id}/soumettre`

Passe la demande de `BROUILLON` à `EN_COMPARAISON`. Renvoie `409`
`DEMANDE_DEJA_SOUMISE` si la demande n'est plus au statut `BROUILLON`.
