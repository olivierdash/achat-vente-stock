# API Commande

Toutes les routes exigent un jeton JWT et le rôle `ACHAT`.

## Lister les bons de commande

`GET /api/v1/bons-commande`

Réponse : `{"ok":true,"data":[{"id_bc":1,"reference":"BC-2026-0001","statut":"EMIS"}]}`.

## Créer un bon de commande

`POST /api/v1/bons-commande`

```json
{"id_demande_achat": 12}
```

Réponse `201` : `{"ok":true,"data":{"id_bc":1}}`.

La demande doit être `VALIDEE` et ne peut avoir qu’un seul BC. Le fournisseur, les délais et les prix du proforma choisi sont copiés dans le BC.

## Consulter un bon de commande

`GET /api/v1/bons-commande/{id}`

Réponse : `{"ok":true,"data":{"id_bc":1,"reference":"BC-2026-0001","lignes":[...]}}`.
