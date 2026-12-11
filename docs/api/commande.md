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

# API Commande

## Bons de commande

| Méthode | Adresse | Rôles | Rôle |
|---|---|---|---|
| GET | /api/v1/bons-commande?statut= | ACHAT, DG, FINANCE, MAGASINIER | Liste des BC |
| GET | /api/v1/bons-commande/{id} | ACHAT, DG, FINANCE, MAGASINIER | Détail avec lignes |
| POST | /api/v1/bons-commande | ACHAT | Crée le BC d'une demande VALIDEE |

### POST /bons-commande
Entrée : `{ "id_demande_achat": 12 }`
Sortie (201) : `{ "ok": true, "data": { "id_bc": 7 } }`

Erreurs (422) : `DEMANDE_INTROUVABLE` (404), `DEMANDE_NON_VALIDEE`, `PROFORMA_NON_CHOISI`, `BC_DEJA_CREE`, `AUCUNE_LIGNE`.

Règles : prix, fournisseur et délai de paiement sont copiés du proforma choisi ;
`date_promise` = aujourd'hui + délai de livraison ; chaque ligne passe en « en route » via `StockService::deplacer`.

### GET /bons-commande/{id}
Sortie : le BC (`reference`, `statut`, `fournisseur_nom`, `delai_paiement_jours`...) et `lignes[]`
(`produit_nom`, `unite`, `quantite_commandee`, `prix_unitaire`, `quantite_acceptee_cumulee`, `reliquat`, `date_promise`, `statut_ligne`).
Montants et quantités en texte (`"1005000.00"`, `"10.000"`).

## Services internes (appelés par d'autres modules)
`BonCommandeService::aLigneOuverte(idBc)`, `majStatutBc(idBc)`, `cloturerSiTermine(idBc)`.