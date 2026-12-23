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

## Saisir un proforma

`POST /api/v1/demandes-achat/{id}/proformas`

Un proforma correspond à **un seul fournisseur** et donne un prix unitaire pour
**chaque ligne** de la demande. La demande doit être au statut `EN_COMPARAISON`
et aucun proforma ne doit encore avoir été choisi.

Entrée :

```json
{
  "id_fournisseur": 2,
  "delai_livraison_jours": 3,
  "delai_paiement_jours": 30,
  "prix_par_ligne": {
    "1": "1000.00",
    "2": "2000.00"
  }
}
```

Les clés de `prix_par_ligne` sont les `id_ligne` de la demande ; les prix sont
des montants décimaux **texte** (`DECIMAL(15,2)`), strictement positifs.

Réponse `201` : le proforma créé, avec ses lignes et son `montant_total`
calculé par la vue `v_proforma_total`.

```json
{
  "ok": true,
  "data": {
    "id_proforma": 4,
    "id_demande_achat": 1,
    "id_fournisseur": 2,
    "fournisseur_nom": "Fournisseur B",
    "delai_livraison_jours": 3,
    "delai_paiement_jours": 30,
    "date_saisie": "2026-12-22 10:15:00",
    "montant_total": "20000.00000",
    "lignes": [
      {
        "id_proforma_ligne": 7,
        "id_proforma": 4,
        "id_ligne": 1,
        "id_produit": 1,
        "quantite_a_acheter": "10.000",
        "prix_unitaire": "1000.00"
      }
    ]
  }
}
```

| Code | Sens |
|---|---|
| `DEMANDE_NON_COMPARAISON` | La demande n'est pas au statut `EN_COMPARAISON` (`409`) |
| `PROFORMA_DEJA_CHOISI` | Un proforma a déjà été choisi (`409`) |
| `FOURNISSEUR_EN_DOUBLE` | Ce fournisseur a déjà un proforma pour cette demande (`409`) |
| `FOURNISSEUR_INTROUVABLE` / `FOURNISSEUR_INACTIF` | Fournisseur inconnu ou désactivé |
| `DELAI_INVALIDE` | Délai négatif |
| `PRIX_PAR_LIGNE_REQUIS` | Tableau `prix_par_ligne` absent ou vide |
| `PRIX_LIGNE_MANQUANT` | Une ligne de la demande n'a pas de prix |
| `PRIX_UNITAIRE_INVALIDE` | Prix à 0, négatif ou non décimal |
| `LIGNE_INCONNUE` | Une clé de `prix_par_ligne` ne correspond à aucune ligne de la demande |

## Lister les proformas d'une demande

`GET /api/v1/demandes-achat/{id}/proformas`

Renvoie la liste des proformas saisis (avec `lignes` et `montant_total`), dans
l'ordre de création. Une demande est prête pour le choix à partir de **3
proformas complets** (`DemandeAchatService::pretePourChoix`).

## Comparer les offres

`GET /api/v1/demandes-achat/{id}/comparaison`

Calcule pour chaque proforma son écart au **moins cher** (`ecart_montant`,
`ecart_pct`) et son statut `candidate` : l'offre doit respecter **les deux**
seuils `ecart_pct <= seuils.pct` et `ecart_montant <= seuils.montant`. Ces
seuils viennent de `ParametreService::seuilEcart($idCategorie)` (valeurs
globales `SEUIL_ECART_PCT` = 1 % et `SEUIL_ECART_MONTANT` = 500 000 Ar par
défaut, remplaçables par catégorie de produits).

Départage :
- priorité `NORMALE` : parmi les offres candidates, livraison la plus rapide,
  puis paiement le plus tardif ;
- priorité `URGENTE` : livraison la plus rapide, puis prix le plus bas, puis
  paiement le plus tardif.

Réponse `200` :

```json
{
  "ok": true,
  "data": {
    "id_demande_achat": 1,
    "reference": "DA-2026-0001",
    "priorite": "NORMALE",
    "id_proforma_choisi": null,
    "derogation": false,
    "commentaire_choix": null,
    "seuils": { "pct": "1.00", "montant": "500000.00" },
    "choix": 2,
    "derogation_proposee": true,
    "offres": [
      {
        "id_proforma": 1,
        "fournisseur_nom": "Fournisseur A",
        "montant_total": "2000000.00000",
        "delai_livraison_jours": 10,
        "delai_paiement_jours": 30,
        "ecart_pct": "0.000",
        "ecart_montant": "0.00000",
        "candidate": true,
        "retenue": false
      }
    ]
  }
}
```

| Code | Sens |
|---|---|
| `DEMANDE_NON_COMPARAISON` | La demande n'est pas au statut `EN_COMPARAISON` (`409`) |
| `PROFORMAS_INSUFFISANTES` | Moins de 3 proformas complets |

## Choisir un fournisseur

`POST /api/v1/demandes-achat/{id}/choix`

Corps (facultatif : sans `id_proforma_choisi`, le choix proposé est retenu) :

```json
{
  "id_proforma_choisi": 2,
  "commentaire_choix": "Délai de livraison critique pour l'atelier"
}
```

La DG gardant le dernier mot, n'importe quel proforma de la demande peut être
retenu. `derogation` est vrai dès que le montant du proforma choisi dépasse le
montant le moins cher ; l'action `CHOIX_PROFORMA` est tracée dans `audit_log`.
Réponse `200` : la comparaison enrichie du choix enregistré.

| Code | Sens |
|---|---|
| `PROFORMA_DEJA_CHOISI` | Un proforma a déjà été retenu (`409`) |
| `PROFORMA_INCONNUE` | `id_proforma_choisi` ne fait pas partie de la demande |
| `PROFORMAS_INSUFFISANTES` | Moins de 3 proformas complets |

## Décider une étape de validation

- `GET /api/v1/validations/a-traiter?id_utilisateur={id}` : liste les demandes en attente que cet utilisateur peut traiter (triées par priorité puis date). Chaque ligne expose `id_etape` (étape active) et `ordre_etape`.
- `POST /api/v1/validations/{idEtape}/decision` corps :

```json
{ "id_utilisateur": 5, "decision": "VALIDEE", "commentaire": "..." }
```

`decision` = `VALIDEE | REFUSEE`. Le commentaire est obligatoire si refus. Réponse `200` : détail de la demande.

Règles : demande `EN_VALIDATION`, étape `EN_ATTENTE` (sinon `409 ETAPE_DEJA_TRAITEE`), étapes précédentes validées, utilisateur ≠ demandeur, utilisateur autorisé (validateur/role attendu ou cible d'escalade). Mise à jour conditionnelle (le premier décide). Après la dernière validation → demande `VALIDEE` + événement `demande.validee` ; après refus → `REJETEE` + événement `demande.rejetee`.

## Lancer la validation

`POST /api/v1/demandes-achat/{id}/lancer-validation`

À appeler après le choix du fournisseur (demande `EN_COMPARAISON` avec un
`id_proforma_choisi`). Calcule le montant depuis `v_proforma_total` du proforma
choisi, détermine la dérogation (choix plus cher que le moins cher), construit
la chaîne (§3.2), enregistre les étapes (la première reçoit
`date_reception_etape`), passe la demande en `EN_VALIDATION` et notifie le
premier validateur. Réponse `200` : le détail de la demande.

| Code | Sens |
|---|---|
| `DEMANDE_NON_COMPARAISON` | La demande n'est pas en comparaison (`409`) |
| `PROFORMA_NON_CHOISI` | Aucun proforma choisi (`409`) |
| `PROFORMA_INTROUVABLE` | Le proforma choisi est introuvable |
| `DEMANDE_DEJA_TRAITEE` | Conflit de statut (`409`) |

## Demandes à valider

`GET /api/v1/validations/a-traiter?id_utilisateur=4`

Renvoie les demandes soumises (`EN_COMPARAISON` ou `EN_VALIDATION`) que ce
validateur peut traiter, **hors ses propres demandes**. Les demandes urgentes
sont renvoyées avant les demandes normales, puis par date de création croissante.

Réponse `200` :

```json
{
  "ok": true,
  "data": [
    {
      "id_demande_achat": 1,
      "reference": "DA-2026-0001",
      "id_demandeur": 3,
      "demandeur": "Jean",
      "id_departement": 2,
      "date_creation": "2026-12-09 19:02:08",
      "date_souhaitee": "2026-12-20",
      "priorite": "NORMALE",
      "motif": "Réapprovisionnement atelier",
      "id_statut": 2,
      "statut": "EN_COMPARAISON",
      "derogation": false
    }
  ]
}
```

## Valider ou rejeter une demande

`POST /api/v1/validations/{idDemande}/decision`

Raccourcis équivalents :

- `POST /api/v1/demandes-achat/{idDemande}/valider`
- `POST /api/v1/demandes-achat/{idDemande}/rejeter`

Corps :

```json
{
  "id_utilisateur": 4,
  "decision": "VALIDEE",
  "commentaire": "Budget vérifié"
}
```

Règles :

- Le validateur doit exister et **ne doit pas être le créateur** de la demande.
  Sinon : `403 AUTO_VALIDATION_INTERDITE`.
- La demande doit être soumise (`EN_COMPARAISON` ou `EN_VALIDATION`).
  Sinon : `422 DEMANDE_NON_SOUMISE`, ou `409 DEMANDE_DEJA_TRAITEE` si elle est
  déjà validée ou rejetée.
- Un refus (`REFUSEE`) exige un commentaire non vide :
  `422 COMMENTAIRE_REFUS_OBLIGATOIRE`.
- La mise à jour est conditionnelle : en cas de décisions simultanées, une
  seule réussit, l'autre reçoit `409 DEMANDE_DEJA_TRAITEE`.
- La décision est tracée dans `etape_validation`, `audit_log` et une
  notification `INFO` est envoyée au demandeur.

Réponse `200` : la demande complète avec son nouveau statut `VALIDEE` ou
`REJETEE`.

| Code | Sens |
|---|---|
| `AUTO_VALIDATION_INTERDITE` | Le validateur est le créateur de la demande |
| `VALIDATEUR_INTROUVABLE` | Utilisateur validateur inconnu |
| `DEMANDE_NON_SOUMISE` | La demande est encore en brouillon |
| `DEMANDE_DEJA_TRAITEE` | La demande a déjà été validée ou rejetée |
| `DECISION_INVALIDE` | Décision différente de `VALIDEE` ou `REFUSEE` |
| `COMMENTAIRE_REFUS_OBLIGATOIRE` | Refus sans commentaire |
