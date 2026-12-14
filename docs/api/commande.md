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

## Bons de livraison (BL)

| Méthode | Adresse | Rôles | Rôle |
|---|---|---|---|
| GET | /api/v1/bons-livraison?id_bc= | ACHAT, DG, FINANCE, MAGASINIER | Liste |
| GET | /api/v1/bons-livraison/{id} | idem | Détail avec lignes |
| POST | /api/v1/bons-livraison | ACHAT, MAGASINIER | Saisit le BL annoncé par le fournisseur |

### POST /bons-livraison
Entrée :
`{ "id_bc": 7, "reference_fournisseur": "BL-F-001", "date_livraison": "2026-12-14", "lignes": [ { "id_bc_ligne": 12, "quantite_annoncee": "20.000" } ] }`
Sortie (201) : `{ "ok": true, "data": { "id_bl": 3 } }`
Erreurs : `BC_INTROUVABLE` (404), `BC_NON_RECEPTIONNABLE`, `BL_DEJA_SAISI`, `LIGNE_HORS_COMMANDE`, `LIGNE_NON_OUVERTE`, `LIGNE_EN_DOUBLE`, `QUANTITE_INVALIDE`, `DATE_INVALIDE`, `LIGNES_REQUISES`, `REFERENCE_BL_INVALIDE`.

## Bons de retour

| Méthode | Adresse | Rôles | Rôle |
|---|---|---|---|
| GET | /api/v1/bons-retour?statut= | ACHAT, DG, FINANCE, MAGASINIER | Liste (champ `en_retard`) |
| GET | /api/v1/bons-retour/{id} | idem | Détail (+ `surplus` conservé éventuel) |
| POST | /api/v1/bons-retour/{id}/accepter | MAGASINIER | Entrée : `{ "date_enlevement_prevue": "2026-12-20" }` |
| POST | /api/v1/bons-retour/{id}/confirmer-enlevement | MAGASINIER | Clôture, sort la quantité de « à retourner » |
| POST | /api/v1/bons-retour/{id}/garder | MAGASINIER | Surplus gardé : crée une demande de régularisation |
| POST | /api/v1/bons-retour/{id}/decider | ACHAT, MAGASINIER | Après délai dépassé |

### POST /bons-retour/{id}/decider
Entrée : `{ "decision": "RELANCER|A_NOS_FRAIS|GARDER|REBUT", "commentaire": "...", "nouvelle_date": "2026-12-30" }`
- `RELANCER` et `A_NOS_FRAIS` : `nouvelle_date` obligatoire (future).
- `REBUT` : `commentaire` obligatoire (accord écrit du fournisseur).
- `GARDER` : uniquement pour un surplus.
Erreurs : `RETOUR_INTROUVABLE` (404), `RETOUR_DEJA_TRAITE` (409), `RETOUR_PAS_EN_RETARD`, `DECISION_INVALIDE`, `COMMENTAIRE_REQUIS`, `DATE_INVALIDE`, `DATE_PASSEE`, `RETOUR_NON_ACCEPTE`, `GARDER_IMPOSSIBLE`.

Statuts : PROPOSE → ACCEPTE → CLOTURE ; PROPOSE/ACCEPTE → REFUSE (surplus gardé) ; REFUSE → ACCEPTE (régularisation rejetée).

## Services internes (appelés par d'autres modules)
`RetourService::creerRetour(idBrLigne, quantite, motif)` (appelé par la réception et par Mino),
`surDemandeValidee(idDemande)` et `surDemandeRejetee(idDemande)` (événements de Fana),
`SuiviRetour` (suivi automatique de Toky).
## Bons de réception (BR)

| Méthode | Adresse | Rôles | Rôle |
|---|---|---|---|
| POST | /api/v1/bons-reception | MAGASINIER | Enregistre le BR en brouillon (un BR par BL) |
| POST | /api/v1/bons-reception/{id}/valider | MAGASINIER | Valide : stock, quarantaine, retours, clôture des lignes |
| GET | /api/v1/bons-reception/{id} | ACHAT, DG, FINANCE, MAGASINIER | Détail avec lignes |

### POST /bons-reception
Entrée :
`{ "id_bl": 3, "lignes": [ { "id_bc_ligne": 12, "quantite_recue": "20.000", "quantite_acceptee": "12.000", "quantite_quarantaine": "0", "quantite_refusee_qualite": "2.000", "quantite_refusee_surplus": "6.000", "date_peremption": null } ] }`
Sortie (201) : `{ "ok": true, "data": { "id_br": 5 } }`
Erreurs : `BL_INTROUVABLE` (404), `BR_DEJA_SAISI`, `BC_NON_RECEPTIONNABLE`, `LIGNE_HORS_COMMANDE`, `LIGNE_NON_OUVERTE`, `LIGNE_EN_DOUBLE`, `QUANTITE_INVALIDE`, `REPARTITION_INCOHERENTE`, `DATE_INVALIDE`, `LIGNES_REQUISES`.

### POST /bons-reception/{id}/valider
Sortie : `{ "ok": true, "data": { "id_br": 5, "statut": "VALIDE" } }`
Erreurs : `BR_INTROUVABLE` (404), `BR_DEJA_VALIDE` (409), `TOLERANCE_DEPASSEE`.
Règles : tout dans une transaction ; le cumul accepté ne peut pas dépasser `ToleranceService::maxAccepte` ;
EN_ROUTE → DISPONIBLE pour la part qui comble le reliquat, extérieur → DISPONIBLE pour le surplus accepté,
extérieur → QUARANTAINE (+ lot), extérieur → A_RETOURNER pour les refus (un bon de retour par motif).

`GET /bons-livraison` renvoie aussi `id_br` (null tant qu'aucun BR n'existe pour le BL).

## Services internes (appelés par d'autres modules)
`ReceptionService::accepterApresQuarantaine(idBcLigne, quantite, idUtilisateur): string` (appelé par Mino) :
contrôle la tolérance, met à jour le cumul et le statut de la ligne, renvoie la part « en route ».

## Reliquats

| Méthode | Adresse | Rôles | Rôle |
|---|---|---|---|
| GET | /api/v1/reliquats?en_retard=1 | ACHAT, DG | Lignes ouvertes avec un reste à livrer |
| POST | /api/v1/reliquats/{idBcLigne}/decision | ACHAT | Décision sur un reliquat |

### GET /reliquats
Chaque élément : `id_bc_ligne`, `reference_bc`, `produit_nom`, `unite`, `fournisseur_nom`, `quantite_commandee`,
`quantite_acceptee_cumulee`, `reliquat`, `prix_unitaire`, `budget_a_liberer`, `date_promise`, `en_retard`,
`partiel`, `nb_relances`, `max_relances`, `relances_restantes`.

### POST /reliquats/{idBcLigne}/decision
Entrée : `{ "decision": "RELANCER|ANNULER_RESTE|COMMANDER_AILLEURS", "commentaire": "...", "nouvelle_date": "2026-12-30" }`
- `RELANCER` : `nouvelle_date` obligatoire (future) ; refusé si `nb_relances` a atteint le paramètre `MAX_RELANCES` (2 par défaut).
- `ANNULER_RESTE` : « en route » diminue du reliquat, la ligne est close (CLOTUREE, ou ANNULEE si rien n'a été reçu), budget libéré indiqué dans l'audit.
- `COMMANDER_AILLEURS` : annule le reste, puis crée un brouillon de demande d'achat pour la quantité annulée.
Erreurs : `LIGNE_INTROUVABLE` (404), `LIGNE_NON_OUVERTE` (409), `RELIQUAT_DEJA_TRAITE` (409), `AUCUN_RELIQUAT`, `DECISION_INVALIDE`, `DATE_INVALIDE`, `RELANCES_EPUISEES`, `QUARANTAINE_EN_COURS`.

## Services internes
`ReliquatService::annulerReste(idBcLigne, idUtilisateur)` ; `SuiviReliquat` (suivi automatique de Toky : début = dernier BR, limite = date promise).
