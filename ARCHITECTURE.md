# Architecture du projet Achat

> Document à suivre à la lettre. Si quelque chose manque ou gêne, on le dit **avant** de coder, on ne contourne pas.
> Base de référence : `database/schema_achat.sql`. Règles métier : `docs/Achat_ventes_stock_organise.md`.

## 0. Choix techniques (figés)

| Sujet | Choix |
|---|---|
| Back-end | **CodeIgniter 4** (PHP 8.1 ou plus), API REST uniquement, JSON |
| Base de données | **MySQL 8.0.16 ou plus** (nécessaire pour les `CHECK`) |
| Front-end | **Vue 3** + Vite + Vue Router + **Pinia** + Axios |
| Connexion | **Jeton JWT** (`firebase/php-jwt`) envoyé dans l'en-tête `Authorization: Bearer ...` |
| Structure de la base | **Un seul fichier SQL** (`schema_achat.sql`), pas de migrations CodeIgniter |
| Calculs d'argent et de quantités | **BCMath** (`bcadd`, `bcmul`…), jamais de `float` |
| Fuseau horaire | `Indian/Antananarivo` (réglé dans `app/Config/App.php`) |

Propriétaires : **[O]** Olivier · **[F]** Fana · **[A]** Aristide · **[M]** Mino · **[T]** Toky

| Module | Dossier | Propriétaire |
|---|---|---|
| Socle (connexion, utilisateurs, catalogue, outils communs) | `Socle` | Olivier |
| Demande d'achat et validation | `Demande` | Fana |
| Commande, réception, retour, reliquat | `Commande` | Aristide |
| Stock, quarantaine, réservation, réclamation | `Stock` | Mino |
| Facture, paiement, notifications, suivi automatique | `Facturation` | Toky |

---

## 1. Arborescence complète

```
projet-achat/
├── README.md                                  [O]
├── .gitignore                                 [O]
│
├── database/
│   ├── schema_achat.sql                       [O]  seul fichier de structure
│   └── seeds/
│       └── demo.sql                           [O]  données de démonstration (exemple du sucre)
│
├── docs/
│   ├── Achat_ventes_stock_organise.md         [O]  règles métier
│   ├── ARCHITECTURE.md                        [O]  ce document
│   └── API.md                                 [tous] une section par module (routes, entrées, sorties)
│
├── backend/                                   (CodeIgniter 4)
│   ├── .env.example                           [O]
│   ├── composer.json                          [O]
│   ├── spark
│   ├── public/
│   │   └── index.php
│   ├── app/
│   │   ├── Commands/
│   │   │   └── VerifierTaches.php             [T]  php spark taches:verifier
│   │   ├── Config/
│   │   │   ├── App.php                        [O]
│   │   │   ├── Database.php                   [O]
│   │   │   ├── Achat.php                      [O]  liste des « surveillants », constantes communes
│   │   │   ├── Events.php                     [O]  événements entre modules (voir 4.3)
│   │   │   ├── Filters.php                    [O]  alias « auth » et « role »
│   │   │   ├── Routes.php                     [O]  inclut les 5 fichiers ci-dessous
│   │   │   └── Routes/
│   │   │       ├── socle.php                  [O]
│   │   │       ├── demande.php                [F]
│   │   │       ├── commande.php               [A]
│   │   │       ├── stock.php                  [M]
│   │   │       └── facturation.php            [T]
│   │   │
│   │   ├── Controllers/Api/V1/
│   │   │   ├── BaseApiController.php          [O]  réponses ok() / erreur() / executer()
│   │   │   ├── Socle/
│   │   │   │   ├── AuthController.php         [O]
│   │   │   │   ├── UtilisateurController.php  [O]
│   │   │   │   ├── DepartementController.php  [O]
│   │   │   │   ├── ParametreController.php    [O]
│   │   │   │   ├── CategorieController.php    [O]
│   │   │   │   ├── ProduitController.php      [O]
│   │   │   │   └── FournisseurController.php  [O]
│   │   │   ├── Demande/
│   │   │   │   ├── DemandeAchatController.php [F]
│   │   │   │   ├── ProformaController.php     [F]
│   │   │   │   └── ValidationController.php   [F]
│   │   │   ├── Commande/
│   │   │   │   ├── BonCommandeController.php  [A]
│   │   │   │   ├── BonLivraisonController.php [A]
│   │   │   │   ├── BonReceptionController.php [A]
│   │   │   │   ├── BonRetourController.php    [A]
│   │   │   │   └── ReliquatController.php     [A]
│   │   │   ├── Stock/
│   │   │   │   ├── StockController.php        [M]
│   │   │   │   ├── ReservationController.php  [M]
│   │   │   │   ├── QuarantaineController.php  [M]
│   │   │   │   └── ReclamationController.php  [M]
│   │   │   └── Facturation/
│   │   │       ├── FactureController.php      [T]
│   │   │       ├── PaiementController.php     [T]
│   │   │       ├── NotificationController.php [T]
│   │   │       └── AuditController.php        [T]
│   │   │
│   │   ├── Domain/                            (toutes les règles métier : un dossier par module)
│   │   │   ├── Socle/
│   │   │   │   ├── AuthService.php            [O]  connexion, jeton, utilisateur courant
│   │   │   │   ├── HierarchieService.php      [O]  superieurDe(), managerDe()
│   │   │   │   ├── ParametreService.php       [O]  get(cle)
│   │   │   │   ├── NumeroService.php          [O]  suivant('DA') → DA-2026-0001
│   │   │   │   ├── NotificationService.php    [O]  notifier(), notifierRole()
│   │   │   │   ├── AuditService.php           [O]  log()
│   │   │   │   └── Surveillable.php           [O]  interface du suivi automatique
│   │   │   ├── Demande/
│   │   │   │   ├── BesoinService.php          [F]  quantité à acheter
│   │   │   │   ├── ComparaisonService.php     [F]  choisirFournisseur()
│   │   │   │   ├── ChaineValidationService.php[F]  construireChaine()
│   │   │   │   ├── DemandeAchatService.php    [F]  création, lancerValidation(), régularisation
│   │   │   │   ├── ValidationService.php      [F]  deciderEtape()
│   │   │   │   └── SuiviValidation.php        [F]  implémente Surveillable
│   │   │   ├── Commande/
│   │   │   │   ├── BonCommandeService.php     [A]  creerDepuisDemande(), cloturerSiTermine()
│   │   │   │   ├── ReceptionService.php       [A]  validerReception(), accepterApresQuarantaine()
│   │   │   │   ├── ToleranceService.php       [A]  maxAccepte() : UNE seule règle de tolérance
│   │   │   │   ├── RetourService.php          [A]  retours, garderSurplus, décisions en retard
│   │   │   │   ├── ReliquatService.php        [A]  deciderReliquat(), annulerReste()
│   │   │   │   ├── SuiviReliquat.php          [A]  implémente Surveillable
│   │   │   │   └── SuiviRetour.php            [A]  implémente Surveillable
│   │   │   ├── Stock/
│   │   │   │   ├── StockService.php           [M]  deplacer(), lire()
│   │   │   │   ├── ReservationService.php     [M]  reserver(), liberer(), consommer()
│   │   │   │   ├── QuarantaineService.php     [M]  creerLot(), sortir()
│   │   │   │   ├── ReclamationService.php     [M]
│   │   │   │   └── SuiviQuarantaine.php       [M]  implémente Surveillable
│   │   │   └── Facturation/
│   │   │       ├── FactureService.php         [T]  saisie, rapprocherFacture()
│   │   │       ├── PaiementService.php        [T]  payerFacture()
│   │   │       └── EcheanceService.php        [T]  traiterEcheance() : rappels et escalades
│   │   │
│   │   ├── Exceptions/
│   │   │   ├── RegleMetierException.php       [O]  code + message + statut HTTP (422 par défaut)
│   │   │   └── NonAutoriseException.php       [O]  403
│   │   ├── Filters/
│   │   │   ├── AuthFilter.php                 [O]  vérifie le jeton
│   │   │   ├── RoleFilter.php                 [O]  vérifie le rôle
│   │   │   └── CorsFilter.php                 [O]
│   │   ├── Helpers/
│   │   │   └── montant_helper.php             [O]  fonctions BCMath communes
│   │   │
│   │   └── Models/                            (un modèle par table, dans le dossier de son propriétaire)
│   │       ├── Socle/        RoleModel, DepartementModel, UtilisateurModel, ParametreModel,
│   │       │                 SequenceReferenceModel, CategorieProduitModel, CategorieDepartementModel,
│   │       │                 ProduitModel, FournisseurModel, NotificationModel, AuditLogModel      [O]
│   │       ├── Demande/      StatutDemandeAchatModel, DemandeAchatModel, DemandeAchatLigneModel,
│   │       │                 ProformaModel, ProformaLigneModel, EtapeValidationModel               [F]
│   │       ├── Commande/     BonCommandeModel, BonCommandeLigneModel, BonLivraisonModel,
│   │       │                 BonLivraisonLigneModel, BonReceptionModel, BonReceptionLigneModel,
│   │       │                 BonRetourModel, SurplusConserveModel                                  [A]
│   │       ├── Stock/        StockModel, MouvementStockModel, LotQuarantaineModel,
│   │       │                 ReservationModel, ReclamationModel                                    [M]
│   │       └── Facturation/  FactureModel, FactureLigneModel, PaiementModel, ExecutionTacheModel   [T]
│   │
│   └── tests/
│       └── Domain/
│           ├── Socle/        HierarchieServiceTest.php, NumeroServiceTest.php          [O]
│           ├── Demande/      ChaineValidationServiceTest.php, ComparaisonServiceTest.php [F]
│           ├── Commande/     ReceptionServiceTest.php, ToleranceServiceTest.php        [A]
│           ├── Stock/        StockServiceTest.php, QuarantaineServiceTest.php          [M]
│           └── Facturation/  FactureServiceTest.php, EcheanceServiceTest.php           [T]
│
└── frontend/                                  (Vue 3 + Vite)
    ├── index.html                             [O]
    ├── package.json                           [O]
    ├── vite.config.js                         [O]  alias « @ » = src/, proxy /api → backend
    ├── .env.example                           [O]  VITE_API_URL
    └── src/
        ├── main.js                            [O]
        ├── App.vue                            [O]
        ├── api/                               (un fichier par module : les vues n'appellent jamais Axios)
        │   ├── http.js                        [O]  Axios + jeton + gestion des erreurs
        │   ├── socle.js                       [O]  auth, utilisateurs, catalogue
        │   ├── demande.js                     [F]
        │   ├── commande.js                    [A]
        │   ├── stock.js                       [M]
        │   └── facturation.js                 [T]
        ├── router/
        │   ├── index.js                       [O]  assemble les modules + garde de connexion
        │   └── modules/
        │       ├── socle.js                   [O]
        │       ├── demande.js                 [F]
        │       ├── commande.js                [A]
        │       ├── stock.js                   [M]
        │       └── facturation.js             [T]
        ├── stores/                            (Pinia)
        │   ├── auth.js                        [O]
        │   ├── demande.js                     [F]
        │   ├── commande.js                    [A]
        │   ├── stock.js                       [M]
        │   └── facturation.js                 [T]  inclut les notifications
        ├── layouts/
        │   ├── MainLayout.vue                 [O]  menu, cloche de notifications
        │   └── AuthLayout.vue                 [O]
        ├── components/
        │   ├── common/                        [O]  composants communs
        │   │   ├── TableauDonnees.vue
        │   │   ├── ModalConfirmation.vue
        │   │   ├── ChampFormulaire.vue
        │   │   ├── StatutBadge.vue
        │   │   ├── MontantAr.vue              affiche 12 060 000 Ar
        │   │   ├── QuantiteUnite.vue          affiche 12 t
        │   │   ├── EtatVide.vue
        │   │   └── Chargement.vue
        │   ├── demande/                       [F]  TableauComparaison.vue, ChaineValidation.vue
        │   ├── commande/                      [A]  LigneReception.vue, RepartitionQuantites.vue
        │   ├── stock/                         [M]  CompteursStock.vue, MouvementsListe.vue
        │   └── facturation/                   [T]  LigneRapprochement.vue, ListeNotifications.vue
        ├── views/
        │   ├── socle/                         [O]
        │   │   ├── Connexion.vue
        │   │   ├── UtilisateursListe.vue
        │   │   ├── DepartementsListe.vue
        │   │   ├── ParametresListe.vue
        │   │   ├── CategoriesListe.vue
        │   │   ├── ProduitsListe.vue
        │   │   ├── ProduitFormulaire.vue
        │   │   ├── FournisseursListe.vue
        │   │   └── FournisseurFormulaire.vue
        │   ├── demande/                       [F]
        │   │   ├── DemandesListe.vue
        │   │   ├── DemandeFormulaire.vue
        │   │   ├── DemandeDetail.vue
        │   │   ├── ProformasSaisie.vue
        │   │   ├── ComparaisonFournisseurs.vue
        │   │   └── MesValidations.vue         file d'attente du validateur
        │   ├── commande/                      [A]
        │   │   ├── BonsCommandeListe.vue
        │   │   ├── BonCommandeDetail.vue
        │   │   ├── BonLivraisonFormulaire.vue
        │   │   ├── BonReceptionFormulaire.vue
        │   │   ├── BonsRetourListe.vue
        │   │   ├── BonRetourDetail.vue
        │   │   └── ReliquatsListe.vue
        │   ├── stock/                         [M]
        │   │   ├── StockListe.vue
        │   │   ├── StockProduitDetail.vue
        │   │   ├── ReservationsListe.vue
        │   │   ├── ReservationFormulaire.vue
        │   │   ├── QuarantaineListe.vue
        │   │   ├── ReclamationsListe.vue
        │   │   └── ReclamationFormulaire.vue
        │   └── facturation/                   [T]
        │       ├── FacturesListe.vue
        │       ├── FactureFormulaire.vue
        │       ├── FactureDetail.vue
        │       ├── PaiementFormulaire.vue
        │       ├── NotificationsListe.vue
        │       └── AuditListe.vue
        ├── utils/
        │   ├── format.js                      [O]  montants, quantités, dates
        │   ├── constants.js                   [O]  statuts et rôles (copie des ENUM de la base)
        │   └── permissions.js                 [O]  « quel rôle voit quel menu »
        └── mocks/                             (fausses données JSON pour avancer sans attendre l'API)
            ├── demande.json                   [F]
            ├── commande.json                  [A]
            ├── stock.json                     [M]
            └── facturation.json               [T]
```

---

## 2. Les trois couches du back-end

```
Controller  →  Service (Domain)  →  Model
(entrée/sortie)  (règles métier)    (une table)
```

| Couche | Ce qu'elle fait | Ce qu'elle ne fait JAMAIS |
|---|---|---|
| **Controller** | Lit la requête, valide les champs, appelle **un** service, renvoie la réponse | Pas de règle métier, pas de SQL |
| **Service** (`Domain/`) | Applique les règles du document métier, ouvre les transactions, écrit l'audit | Pas de lecture de la requête HTTP |
| **Model** | Lit et écrit **une** table | Pas de règle métier |

---

## 3. Conventions

### 3.1 Noms

| Élément | Règle | Exemple |
|---|---|---|
| Classes PHP et fichiers | PascalCase | `BonReceptionService` |
| Méthodes PHP | camelCase | `validerReception()` |
| Tables et colonnes | snake_case, comme dans le schéma | `bon_commande_ligne` |
| Clés JSON | snake_case, **identiques aux colonnes** | `quantite_acceptee` |
| Routes | kebab-case, pluriel | `/api/v1/bons-commande` |
| Composants Vue | PascalCase | `BonReceptionFormulaire.vue` |
| Fichiers JS | camelCase ou minuscules | `demande.js` |
| Textes affichés | Français | |

### 3.2 Format des réponses de l'API

Succès : `{ "ok": true, "data": ... }`
Erreur : `{ "ok": false, "erreur": { "code": "STOCK_INSUFFISANT", "message": "..." } }`

| Statut HTTP | Quand |
|---|---|
| 200 / 201 | Succès / création réussie |
| 401 | Pas connecté ou jeton expiré |
| 403 | Connecté, mais le rôle ne permet pas l'action |
| 404 | Élément introuvable |
| 409 | Déjà traité (par exemple une étape de validation déjà décidée) |
| 422 | Règle métier ou validation refusée |

Un service qui refuse une action lance `RegleMetierException('CODE_EN_MAJUSCULES', 'Message en français')`. Le contrôleur ne l'attrape pas : `BaseApiController::executer()` la transforme en réponse 422.

### 3.3 Argent, quantités, dates

- **Montants** : `DECIMAL(15,2)` en base, **texte** dans le JSON (`"12060000.00"`), calculés avec BCMath. Le front les formate avec `MontantAr.vue`.
- **Quantités** : `DECIMAL(12,3)`, même principe.
- **Dates** : `YYYY-MM-DD` ou `YYYY-MM-DD HH:MM:SS`, heure de Madagascar.

### 3.4 Transactions et audit

- Un service qui modifie plusieurs tables ouvre une transaction (`$db->transStart()` … `transComplete()`) ; CodeIgniter gère l'imbrication.
- **Tout changement d'état** (validation, réception, paiement, décision) écrit dans `AuditService::log()`.
- **Tout mouvement de stock** passe par `StockService::deplacer()`, jamais par un `UPDATE stock` direct.

### 3.5 Droits

Les droits se déclarent **dans le fichier de routes** avec le filtre `role` (par exemple `'filter' => 'role:FINANCE'`), et sont revérifiés dans le service quand la règle l'exige (le demandeur ne valide pas sa propre demande).

---

## 4. Comment les modules se parlent

### 4.1 Règle d'or

> **On peut lire** une table d'un autre module, via **son Model**.
> **On n'écrit jamais** dans une table d'un autre module : on appelle **son Service**.

### 4.2 Les seuls appels autorisés entre modules

| Fournisseur | Méthode publique | Utilisée par |
|---|---|---|
| **[O]** `HierarchieService` | `superieurDe(idUtilisateur)` | Fana, Toky, tous les suivis |
| **[O]** `ParametreService` | `get(cle)` | Tous |
| **[O]** `NumeroService` | `suivant(type)` | Fana, Aristide |
| **[O]** `NotificationService` | `notifier(...)`, `notifierRole(...)` | Tous |
| **[O]** `AuditService` | `log(...)` | Tous |
| **[M]** `StockService` | `deplacer(...)`, `lire(idProduit)` | Aristide, Fana (calcul du besoin), Toky |
| **[M]** `QuarantaineService` | `creerLot(...)` | Aristide (à la réception) |
| **[A]** `ToleranceService` | `maxAccepte(...)` | Aristide, Mino |
| **[A]** `ReceptionService` | `accepterApresQuarantaine(idBcLigne, quantite)` : vérifie la tolérance, met à jour la ligne de commande, renvoie la part « en route » | Mino (sortie de quarantaine) |
| **[A]** `RetourService` | `creerRetour(idBrLigne, quantite, motif)` | Mino (quarantaine → retour) |
| **[A]** `BonCommandeService` | `creerDepuisDemande(idDemande)`, `aLigneOuverte(idBc)`, `cloturerSiTermine(idBc)` | Fana, Toky |
| **[F]** `DemandeAchatService` | `creerRegularisation(...)`, `creerBrouillon(...)`, `cloturer(idDemande)` | Aristide (surplus gardé, commander ailleurs, clôture de la demande) |
| **[A]** vue SQL `v_br_ligne_facturable` | lecture | Toky |

Si un appel qui n'est **pas** dans ce tableau devient nécessaire, on l'ajoute ici **d'abord**, après accord du propriétaire.

### 4.3 Événements (pour éviter les dépendances circulaires)

Quand une demande est entièrement validée ou rejetée, Fana **déclenche un événement** ; il n'appelle pas Aristide directement :

| Événement | Déclenché par | Écouté par (déclaré dans `Config/Events.php`, [O]) |
|---|---|---|
| `demande.validee` | `ValidationService` [F] | `RetourService::surDemandeValidee()` [A] |
| `demande.rejetee` | `ValidationService` [F] | `RetourService::surDemandeRejetee()` [A] |

Aristide s'en sert uniquement pour les **demandes de régularisation** (surplus gardé).

### 4.4 Le suivi automatique (rappels et escalades)

Toky écrit `EcheanceService` et la commande `VerifierTaches`, **sans toucher aux tables des autres**. Chaque propriétaire expose ses éléments à surveiller en implémentant l'interface `Surveillable` (écrite par Olivier) :

| Classe | Propriétaire | Surveille |
|---|---|---|
| `SuiviValidation` | Fana | Étapes de validation |
| `SuiviReliquat` | Aristide | Lignes de commande à reliquat |
| `SuiviRetour` | Aristide | Bons de retour |
| `SuiviQuarantaine` | Mino | Lots en quarantaine |

Chacune fournit : la liste des éléments à surveiller (début, limite, destinataires du rappel, cible de l'escalade), et deux marquages **conditionnels** (`marquerRappel`, `marquerEscalade`) qui ne modifient la ligne que si l'action n'a pas déjà été faite. La liste des classes est dans `Config/Achat.php`.

---

## 5. Routes réservées par module

Aucun module ne crée de route hors de son préfixe.

| Module | Préfixes dans `/api/v1/` |
|---|---|
| Socle [O] | `auth`, `utilisateurs`, `departements`, `parametres`, `categories`, `produits`, `fournisseurs` |
| Demande [F] | `demandes-achat` (dont `/{id}/proformas`, `/{id}/choix`), `validations` |
| Commande [A] | `bons-commande`, `bons-livraison`, `bons-reception`, `bons-retour`, `reliquats` |
| Stock [M] | `stock`, `mouvements-stock`, `reservations`, `quarantaine`, `reclamations` |
| Facturation [T] | `factures`, `paiements`, `notifications`, `audit` |

Chaque fichier `Config/Routes/<module>.php` est inclus par `Routes.php` : **personne ne modifie `Routes.php` sauf Olivier**, ce qui évite les conflits de fusion.

---

## 6. Règles pour éviter les imprévus

1. **Un seul fichier de structure** : `schema_achat.sql`, modifié par Olivier après accord de l'équipe. Aucune colonne ajoutée « dans son coin ».
2. **Chaque table a un propriétaire** (celui de son dossier `Models/`). Lui seul l'écrit.
3. **Aucun SQL dans un contrôleur.**
4. **Aucune règle métier dans un contrôleur, un modèle ou un composant Vue.**
5. **Les vues Vue n'appellent jamais Axios** : elles passent par `api/<module>.js` puis le store.
6. **Pas de `float`** pour l'argent et les quantités.
7. **Les statuts** (ENUM de la base) sont copiés dans `utils/constants.js` ; on ne retape jamais « EN_ATTENTE » à la main dans une vue.
8. **Un fichier = un propriétaire.** On ne modifie pas le fichier d'un autre : on lui demande.
9. **Un nouveau fichier** est créé **dans le dossier de son module**, nommé selon la section 3.1.
10. **Les textes** sont en français, **les noms de code** suivent la section 3.1.
11. **Pas de dépendance ajoutée** (Composer ou npm) sans accord d'Olivier.
12. **Toute route** est documentée dans `docs/API.md` (méthode, adresse, rôle autorisé, exemple d'entrée et de sortie) **avant** que le front s'en serve.
13. **Pas de secret dans Git** : mot de passe de base et clé JWT vivent dans `.env` (jamais commité) ; seul `.env.example` est partagé.
14. **Un test par règle importante** dans `backend/tests/Domain/<module>/`, y compris les cas qui doivent être **refusés**.

---

## 7. Travail avec Git

| Sujet | Règle |
|---|---|
| Branche principale | `main` : protégée, jamais de commit direct |
| Branche de travail | `feature/<module>-<sujet>`, par exemple `feature/stock-deplacer` |
| Fusion | Par demande de fusion (*pull request*), relue par **une autre personne** |
| Messages de commit | `[stock] ajoute la fonction deplacer` |
| Avant de commencer | `git pull` sur `main`, puis créer sa branche |
| Fichiers de configuration communs | Seul Olivier fusionne dedans |

---

## 8. Ordre de démarrage

| Étape | Qui | Quoi |
|---|---|---|
| 1 | Olivier | Crée l'arborescence vide, `.env.example`, charge `schema_achat.sql`, pousse sur `main` |
| 2 | Tous | Clonent, lancent le back et le front, vérifient qu'ils tournent |
| 3 | Olivier | `BaseApiController`, `RegleMetierException`, connexion, `ParametreService`, `NumeroService`, `NotificationService`, `AuditService`, `Surveillable`, `http.js`, `MainLayout.vue` |
| 3 bis | Mino | `StockService::deplacer()` en premier (tout le monde en dépend) |
| 4 | Fana, Aristide, Mino, Toky | Chacun écrit son module, ses écrans avec les fausses données de `mocks/` |
| 5 | Tous | Branchent les contacts de la section 4.2, puis jouent le scénario complet du sucre |
