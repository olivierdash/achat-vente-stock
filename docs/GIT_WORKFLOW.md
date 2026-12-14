# Organisation Git du projet Achat

> Document à suivre à la lettre par toute l'équipe : **Olivier, Fana, Aristide, Mino, Toky**.
> Il complète `ARCHITECTURE.md` (où est chaque fichier) et `Achat_ventes_stock_organise.md` (règles métier).
> Ici : **quelle branche, quelles tâches, quels fichiers, quel code**.

---

## 1. L'arbre des branches

```
main                                   livraison finale (tag v1.0) : aucun travail direct
└── dev                                BRANCHE STABLE D'INTÉGRATION (la « production » pour l'instant)
    │
    ├── socle/stable                   [Olivier]
    │   ├── socle/base-api
    │   ├── socle/auth
    │   ├── socle/hierarchie-parametres
    │   ├── socle/catalogue
    │   ├── socle/notif-audit
    │   ├── socle/front-base
    │   ├── socle/ecrans-socle
    │   └── socle/donnees-demo
    │
    ├── demande/stable                 [Fana]
    │   ├── demande/besoin-et-demande
    │   ├── demande/proformas
    │   ├── demande/comparaison
    │   ├── demande/chaine-validation
    │   ├── demande/decision-etape
    │   └── demande/contacts-externes
    │
    ├── commande/stable                [Aristide]
    │   ├── commande/tolerance
    │   ├── commande/bon-commande
    │   ├── commande/livraison-retour
    │   ├── commande/reception
    │   └── commande/reliquat
    │
    ├── stock/stable                   [Mino]
    │   ├── stock/deplacer
    │   ├── stock/consultation
    │   ├── stock/reservation
    │   ├── stock/quarantaine
    │   └── stock/reclamation
    │
    ├── facturation/stable             [Toky]
    │   ├── facturation/facture
    │   ├── facturation/paiement
    │   ├── facturation/notifications-audit
    │   └── facturation/echeance
    │
    └── integration/<sujet>            corrections après fusion dans dev (créées à la demande)
```

Avant tout, `socle/squelette` (Olivier) est fusionnée dans `dev` : c'est le **tronc commun** dont partent toutes les autres branches (étape 0, section 8).

### Rôle de chaque type de branche

| Branche | Rôle | Qui y écrit |
|---|---|---|
| `main` | Version livrée | Personne directement ; reçoit `dev` à la fin |
| `dev` | Version stable qui réunit tous les modules | Personne directement ; reçoit les branches `stable` |
| `<module>/stable` | **Branche stable personnelle** : tout ce qui est dedans fonctionne | Personne directement ; reçoit les sous-branches |
| `<module>/<sujet>` | **Sous-branche** : un travail précis, avec une fin | Le propriétaire du module |
| `integration/<sujet>` | Correction d'un problème apparu quand les modules sont réunis dans `dev` | Qui est concerné |

---

## 2. Les règles

1. **On ne commite jamais directement** sur `main`, `dev` ni `<module>/stable`. Tout passe par une **Pull Request (PR)**.
2. **Chaque sous-branche part de `<module>/stable`** de son module, et y revient par PR (fusion en *squash*, pour un historique propre).
3. **Chaque branche `stable` entre dans `dev` par PR** (fusion normale, avec commit de fusion), seulement quand elle respecte la définition de « stable » (section 5).
4. **Relecture croisée obligatoire** : une PR n'est fusionnée qu'après l'accord d'**une autre personne** :

   | Auteur | Relu par |
   |---|---|
   | Olivier | Toky |
   | Fana | Olivier |
   | Aristide | Fana |
   | Mino | Aristide |
   | Toky | Mino |

5. **Olivier fusionne dans `dev`** (il est l'intégrateur) ; Toky fusionne les PR d'Olivier.
6. **On ne touche pas aux fichiers d'un autre module** : les propriétaires sont fixés dans `ARCHITECTURE.md` et dans le fichier `CODEOWNERS` (section 6). Besoin d'un changement ailleurs : on demande au propriétaire.
7. **Changement de la base** (`schema_achat.sql`) : uniquement par Olivier, dans une branche `integration/schema-<sujet>` partie de `dev`, fusionnée **tout de suite** dans `dev`. Ensuite, **chacun synchronise sa branche stable** (section 3.3).
8. **Une sous-branche = un sujet.** Elle dure quelques jours au maximum. Après fusion, on la **supprime** ; pour corriger plus tard, on en crée une nouvelle (`<module>/<sujet>-correctif`).
9. **Messages de commit** : `[module] verbe + quoi`, par exemple `[stock] ajoute la fonction deplacer`.
10. **Aucun secret dans Git** : jamais de `.env`, de mot de passe ou de clé JWT.
11. **Chaque PR** met à jour la documentation de son module (`docs/api/<module>.md`) et ajoute les tests des règles écrites.

---

## 3. Le cycle de travail

### 3.1 Travailler sur une sous-branche

```bash
git fetch origin
git checkout socle/auth                     # la sous-branche (déjà créée par Olivier)
git merge origin/socle/stable               # récupérer le dernier état de sa branche stable

# ... coder, tester ...
git add -A
git commit -m "[socle] ajoute AuthService::connecter"
git push
```

Puis, sur GitHub : **PR** de `socle/auth` vers `socle/stable` → relecture → **Squash and merge** → supprimer la sous-branche.

### 3.2 Faire entrer une branche stable dans `dev`

Quand la branche `stable` d'un module est prête (section 5) : **PR** de `<module>/stable` vers `dev`, titre `[module] jalon N`, relue puis fusionnée par Olivier (**Create a merge commit**). On peut le faire **plusieurs fois** (un jalon à la fois), tant que la branche reste stable.

### 3.3 Récupérer ce que les autres ont mis dans `dev`

À faire **au début de chaque séance** quand `dev` a changé :

1. Sur GitHub : **PR** avec pour base `<module>/stable` et pour comparaison `dev` (titre `[module] sync dev`), relue, **Create a merge commit**.
2. Ensuite, dans chaque sous-branche en cours : `git merge origin/<module>/stable`.

Si un conflit touche un fichier qui n'est pas à toi : **tu t'arrêtes et tu demandes** au propriétaire.

---

## 4. Les jalons : dans quel ordre on réunit dans `dev`

| Jalon | Contenu fusionné dans `dev` | Qui |
|---|---|---|
| **J0** | `socle/squelette` : arborescence, back et front qui démarrent, `schema_achat.sql` | Olivier |
| **J1** | `socle/stable` (base-api, auth, hierarchie-parametres, notif-audit) + `stock/stable` (au moins `stock/deplacer`) | Olivier, Mino |
| **J2** | `demande/stable`, `commande/stable`, suite de `stock/stable` et `socle/stable` (catalogue, front, données de démo) | Fana, Aristide, Mino, Olivier |
| **J3** | `facturation/stable` (facture, paiement, notifications, suivi automatique) | Toky |
| **J4** | Scénario complet du sucre joué sur `dev` ; corrections par `integration/<sujet>` | Tous |
| **J5** | `dev` → `main`, tag `v1.0` | Olivier |

Ainsi, les modules dont les autres dépendent (socle et `deplacer`) arrivent en premier, et on ne réunit pas cinq gros blocs le dernier jour.

---

## 5. Quand une branche est-elle « stable » ?

Une branche `<module>/stable` peut entrer dans `dev` seulement si **toutes** ces conditions sont remplies :

- [ ] Le back démarre et le front compile sans erreur.
- [ ] Les **tests du module passent**, y compris les cas qui doivent être **refusés**.
- [ ] Les fonctions publiques listées dans `ARCHITECTURE.md` (section 4.2) existent **avec la signature prévue**.
- [ ] `docs/api/<module>.md` décrit chaque route (méthode, adresse, rôle autorisé, exemple d'entrée et de sortie).
- [ ] `schema_achat.sql` n'a **pas** été modifié (sinon, passer par Olivier).
- [ ] Aucun fichier d'un autre module n'a été modifié.
- [ ] La branche a été synchronisée avec `dev` **le jour même** (section 3.3) et ne produit aucun conflit.
- [ ] Aucun secret ni fichier temporaire dans les commits.

---

## 6. Réglages GitHub (à faire une fois, par Olivier)

**Protéger les branches** : *Settings → Branches → Add branch ruleset*.

| Motif de branche | Règles à cocher |
|---|---|
| `main` | PR obligatoire, 2 approbations, push direct interdit, suppression interdite |
| `dev` | PR obligatoire, 1 approbation, push direct interdit, suppression interdite |
| `*/stable` | PR obligatoire, 1 approbation, push direct interdit, suppression interdite |

**Fichier** `.github/CODEOWNERS` (remplacer par les vrais noms d'utilisateur GitHub) : chaque PR demande automatiquement la relecture du propriétaire du dossier.

```
# Commun : Olivier
/database/                                 @olivier-github
/docs/                                     @olivier-github
/backend/app/Config/                       @olivier-github
/backend/app/Filters/                      @olivier-github
/backend/app/Exceptions/                   @olivier-github
/backend/app/Helpers/                      @olivier-github
/backend/app/Controllers/Api/V1/BaseApiController.php  @olivier-github
/frontend/src/components/common/           @olivier-github
/frontend/src/utils/                       @olivier-github
/frontend/src/layouts/                     @olivier-github

# Modules (les lignes suivantes l'emportent sur les précédentes)
/backend/app/*/Socle/                      @olivier-github
/backend/app/Controllers/Api/V1/Socle/     @olivier-github
/backend/app/Domain/Socle/                 @olivier-github
/backend/app/Models/Socle/                 @olivier-github

/backend/app/Controllers/Api/V1/Demande/   @fana-github
/backend/app/Domain/Demande/               @fana-github
/backend/app/Models/Demande/               @fana-github
/backend/app/Config/Routes/demande.php     @fana-github
/frontend/src/**/demande*                  @fana-github

/backend/app/Controllers/Api/V1/Commande/  @aristide-github
/backend/app/Domain/Commande/              @aristide-github
/backend/app/Models/Commande/              @aristide-github
/backend/app/Config/Routes/commande.php    @aristide-github
/frontend/src/**/commande*                 @aristide-github

/backend/app/Controllers/Api/V1/Stock/     @mino-github
/backend/app/Domain/Stock/                 @mino-github
/backend/app/Models/Stock/                 @mino-github
/backend/app/Config/Routes/stock.php       @mino-github
/frontend/src/**/stock*                    @mino-github

/backend/app/Controllers/Api/V1/Facturation/ @toky-github
/backend/app/Domain/Facturation/           @toky-github
/backend/app/Models/Facturation/           @toky-github
/backend/app/Commands/                     @toky-github
/backend/app/Config/Routes/facturation.php @toky-github
/frontend/src/**/facturation*              @toky-github
```

**Modèle de PR** : `.github/pull_request_template.md`

```
## Ce que fait cette PR
(une ou deux phrases)

## Branche source → cible
`socle/auth` → `socle/stable`

## Vérifications
- [ ] Tests ajoutés et qui passent (cas refusés inclus)
- [ ] docs/api/<module>.md à jour
- [ ] Aucun fichier d'un autre module modifié
- [ ] schema_achat.sql non modifié
- [ ] Synchronisé avec dev aujourd'hui
```

---

## 7. Les branches et leurs tâches

> **Lecture** : pour chaque branche, **Dépend de** = ce qu'il faut déjà avoir ; **Fichiers** = ce qu'on crée ou modifie ; **À coder** = fonctions et routes attendues ; **Terminé quand** = critère de fin. Les chemins sont ceux de `ARCHITECTURE.md`.
> Les règles métier exactes sont dans `Achat_ventes_stock_organise.md` (la section citée est indiquée).
> Si une fonction d'un autre module n'est pas encore disponible, on code contre sa **signature** (`ARCHITECTURE.md`, section 4.2) avec une fausse classe dans les tests.

---

### 7.1 Olivier : module `socle`

#### Étape 0 : `socle/squelette` (avant toutes les autres, fusionnée dans `dev` = J0)
**Objectif :** un projet qui démarre, dont tout le monde part.
**À faire :**
- Créer le dépôt avec `main` et `dev`, puis la branche `socle/squelette` depuis `dev`.
- Créer toute l'arborescence de `ARCHITECTURE.md` (dossiers vides avec un fichier `.gitkeep`).
- `backend/` : installer CodeIgniter 4 (`composer create-project codeigniter4/appstarter backend`), puis `composer require firebase/php-jwt`.
- `frontend/` : créer le projet Vue 3 avec Vite, puis `npm install pinia vue-router axios`.
- Ajouter : `README.md` (comment lancer back et front), `.gitignore` (`.env`, `vendor/`, `node_modules/`, `writable/`), `backend/.env.example`, `frontend/.env.example`.
- Copier dans `database/` le fichier `schema_achat.sql`, dans `docs/` les trois documents (`ARCHITECTURE.md`, `GIT_WORKFLOW.md`, `Achat_ventes_stock_organise.md`) et créer `docs/api/` (cinq fichiers vides).
- `app/Config/App.php` : fuseau horaire `Indian/Antananarivo`.
**Terminé quand :** les quatre autres personnes clonent `dev`, lancent le back et le front, et chargent le schéma SQL sans erreur.

#### `socle/base-api` : les fondations de l'API
**Dépend de :** le squelette.
**Fichiers :** `Controllers/Api/V1/BaseApiController.php` · `Exceptions/RegleMetierException.php`, `NonAutoriseException.php` · `Helpers/montant_helper.php` · `Config/Filters.php`, `Filters/CorsFilter.php` · `Config/Routes.php` et les cinq `Config/Routes/*.php` · `Config/Achat.php`
**À coder :**
- `BaseApiController` : `ok($data = null, int $code = 200)`, `erreur(string $code, string $message, int $http = 422)`, `executer(callable $action, int $codeSucces = 200)`. `executer` attrape `RegleMetierException` (réponse selon son statut HTTP, 422 par défaut) et `NonAutoriseException` (403).
- `RegleMetierException(string $codeErreur, string $message, int $statutHttp = 422)` avec `codeErreur()` et `statutHttp()`.
- `montant_helper.php` (BCMath, textes en entrée et en sortie) : `montant_add`, `montant_sub`, `montant_mul`, `montant_div`, `montant_cmp` (renvoie −1, 0 ou 1), `montant_ecart_pct(string $prix, string $prixMin): string`.
- `Routes.php` inclut les cinq fichiers de modules dans le groupe `api/v1` ; route `GET /api/v1/ping` qui renvoie `{ "ok": true, "data": "pong" }`.
**Terminé quand :** `/ping` répond ; une `RegleMetierException` lancée dans un test donne une réponse JSON 422 au bon format ; `montant_add('0.1', '0.2')` donne `'0.300'`.

#### `socle/auth` : connexion et droits
**Dépend de :** `socle/base-api`.
**Fichiers :** `Domain/Socle/AuthService.php` · `Filters/AuthFilter.php`, `RoleFilter.php` · `Controllers/Api/V1/Socle/AuthController.php` · `Models/Socle/UtilisateurModel.php`, `RoleModel.php` · `Config/Routes/socle.php` · `tests/Domain/Socle/AuthServiceTest.php`
**À coder :**
- `AuthService::connecter(string $email, string $motDePasse): array` → `['jeton' => ..., 'utilisateur' => [id_utilisateur, nom, email, role, id_departement]]`. Erreurs : `IDENTIFIANTS_INVALIDES` (401), `COMPTE_INACTIF` (401). Mot de passe vérifié avec `password_verify`.
- `genererJeton(array $utilisateur): string` (durée 8 h), `verifierJeton(string $jeton): array`, `utilisateurCourant(): ?array`.
- `AuthFilter` : lit `Authorization: Bearer ...`, vérifie le jeton **et** que l'utilisateur est toujours `actif` (relu en base à chaque appel), sinon 401.
- `RoleFilter` : s'utilise avec `'filter' => 'role:FINANCE,DG'` ; renvoie 403 si le rôle n'est pas dans la liste.
- Routes : `POST /api/v1/auth/connexion`, `GET /api/v1/auth/moi`.
**Terminé quand :** les tests passent pour mauvais mot de passe, compte inactif, jeton expiré, jeton falsifié et rôle interdit.

#### `socle/hierarchie-parametres` : hiérarchie, paramètres, numérotation
**Dépend de :** `socle/auth`.
**Fichiers :** `Domain/Socle/HierarchieService.php`, `ParametreService.php`, `NumeroService.php` · `Models/Socle/DepartementModel.php`, `ParametreModel.php`, `SequenceReferenceModel.php` · `Controllers/Api/V1/Socle/DepartementController.php`, `UtilisateurController.php`, `ParametreController.php` · tests
**À coder :**
- `HierarchieService::superieurDe(int $idUtilisateur): ?array` (algorithme de la section 1 du document métier : monte les départements, saute le manager qui est la personne elle-même ou inactif, 10 niveaux maximum, sinon un utilisateur de rôle DG) et `managerDe(int $idDepartement): ?array`.
- `ParametreService::get(string $cle): string`, `getInt(string $cle): int`, `set(string $cle, string $valeur): void`, et `seuilEcart(int $idCategorie): array` qui renvoie `['pct' => ..., 'montant' => ...]` (la valeur de la catégorie si elle existe, sinon la valeur globale).
- `NumeroService::suivant(string $type): string` → `DA-2026-0001` ; transaction avec verrouillage de la ligne (`SELECT ... FOR UPDATE`), recommence à 1 chaque année.
- Routes : `GET/POST/PUT /departements`, `PUT /departements/{id}/manager`, `GET/POST/PUT /utilisateurs`, `POST /utilisateurs/{id}/desactiver`, `GET /parametres`, `PUT /parametres/{cle}`. La gestion des utilisateurs, départements et paramètres est réservée au rôle **DG** (pas de rôle administrateur pour l'instant).
**Terminé quand :** avec l'exemple Production / Atelier : le supérieur de Jean est Rakoto, celui de Rakoto est Rasoa ; un manager inactif est sauté ; deux appels à `suivant('DA')` donnent `DA-2026-0001` puis `DA-2026-0002`.

#### `socle/catalogue` : catégories, produits, fournisseurs
**Dépend de :** `socle/hierarchie-parametres`.
**Fichiers :** `Models/Socle/CategorieProduitModel.php`, `CategorieDepartementModel.php`, `ProduitModel.php`, `FournisseurModel.php` · `Controllers/Api/V1/Socle/CategorieController.php`, `ProduitController.php`, `FournisseurController.php` · tests
**À coder :**
- Routes : `GET/POST/PUT /categories`, `PUT /categories/{id}/departements` (qui peut demander quoi), `GET/POST/PUT /produits`, `POST /produits/{id}/desactiver`, `GET/POST/PUT /fournisseurs`, `POST /fournisseurs/{id}/desactiver`.
- Validation : code produit unique, tolérance ≥ 0, durée de quarantaine > 0, délai de retour > 0.
- Écriture réservée au rôle **ACHAT** ; lecture pour tous les utilisateurs connectés.
**Terminé quand :** créer un produit crée automatiquement sa ligne de stock (déclencheur SQL) ; une tolérance négative est refusée.

#### `socle/notif-audit` : notifications, audit, interface du suivi, événements
**Dépend de :** `socle/hierarchie-parametres`.
**Fichiers :** `Domain/Socle/NotificationService.php`, `AuditService.php`, `Surveillable.php` · `Models/Socle/NotificationModel.php`, `AuditLogModel.php` · `Config/Achat.php`, `Config/Events.php` · tests
**À coder :**
- `NotificationService::notifier(int $idDestinataire, string $type, string $message, ?string $typeCible = null, ?int $idCible = null): void`
- `notifierRole(string $role, string $type, string $message, ?string $typeCible = null, ?int $idCible = null, ?int $sauf = null): void` (tous les utilisateurs actifs du rôle, sauf un)
- `lister(int $idUtilisateur, bool $nonLuesSeulement = false, int $limite = 50): array`, `nombreNonLues(int $idUtilisateur): int`, `marquerLue(int $idNotification, int $idUtilisateur): void`, `toutMarquerLu(int $idUtilisateur): void`
- `AuditService::log(?int $idUtilisateur, string $action, string $typeCible, int $idCible, array $details = []): void` et `lister(string $typeCible, int $idCible): array`
- Interface `Surveillable` : `elementsASurveiller(): array` (chaque élément : `id`, `date_debut`, `date_limite`, `destinataires_rappel` (liste d'identifiants), `cible_escalade` (identifiant ou vide), `libelle`), `marquerRappel(int $id): bool`, `marquerEscalade(int $id, int $idVers): bool` (ces deux dernières ne modifient la ligne que si l'action n'a pas encore été faite et renvoient `false` sinon).
- `Config/Achat.php` : liste `SURVEILLANTS` (`SuiviValidation`, `SuiviReliquat`, `SuiviRetour`, `SuiviQuarantaine`).
- `Config/Events.php` : écouteurs de `demande.validee` et `demande.rejetee` vers `RetourService::surDemandeValidee()` et `surDemandeRejetee()`, avec vérification que la classe existe (elle arrive avec la branche d'Aristide).
**Terminé quand :** `notifierRole('FINANCE', ...)` crée une notification par utilisateur actif de ce rôle ; `marquerLue` refuse la notification d'un autre utilisateur.

#### `socle/front-base` : les bases de l'interface
**Dépend de :** `socle/auth`.
**Fichiers :** `frontend/` : `vite.config.js` (alias `@` = `src/`, proxy `/api`) · `src/main.js`, `App.vue` · `src/api/http.js`, `api/socle.js` · `src/router/index.js` · `src/stores/auth.js` · `src/layouts/MainLayout.vue`, `AuthLayout.vue` · `src/components/common/` : `TableauDonnees.vue`, `ModalConfirmation.vue`, `ChampFormulaire.vue`, `StatutBadge.vue`, `MontantAr.vue`, `QuantiteUnite.vue`, `EtatVide.vue`, `Chargement.vue` · `src/utils/format.js`, `constants.js`, `permissions.js`
**À coder :**
- `http.js` : Axios avec le jeton ajouté à chaque requête, la réponse réduite à `data`, l'erreur renvoyée sous la forme `{ code, message }`, et retour à la page de connexion sur un 401.
- `router/index.js` : assemble les fichiers `router/modules/*.js` ; garde de navigation (connecté, rôle autorisé).
- `stores/auth.js` : `connecter(email, motDePasse)`, `deconnecter()`, `utilisateur`, `token`.
- `format.js` : `formatMontant(texte)` (`"12060000.00"` → `12 060 000 Ar`), `formatQuantite(texte, unite)`, `formatDate(texte)`.
- `constants.js` : statuts et rôles, copie des valeurs `ENUM` du schéma ; `permissions.js` : `peutVoir(menu, role)`.
- `MainLayout.vue` : menu par module (masqué selon le rôle) et un emplacement pour la cloche de notifications (branchée par Toky).
**Terminé quand :** on peut se connecter avec un utilisateur de démonstration ; le menu cache les entrées interdites ; un 401 renvoie à la connexion.

#### `socle/ecrans-socle` : les écrans du socle
**Dépend de :** `socle/front-base`, `socle/catalogue`.
**Fichiers :** `src/views/socle/` : `Connexion.vue`, `UtilisateursListe.vue`, `DepartementsListe.vue`, `ParametresListe.vue`, `CategoriesListe.vue`, `ProduitsListe.vue`, `ProduitFormulaire.vue`, `FournisseursListe.vue`, `FournisseurFormulaire.vue` · `src/router/modules/socle.js`
**À coder :** un écran par fichier, qui utilise `api/socle.js` ; désactiver un utilisateur, un produit ou un fournisseur passe par `ModalConfirmation` ; le formulaire produit expose surplus autorisé, tolérance et durée de quarantaine.
**Terminé quand :** on crée un produit depuis l'écran et on le retrouve dans la liste.

#### `socle/donnees-demo` : jeu de données et documentation
**Dépend de :** `socle/catalogue`.
**Fichiers :** `database/seeds/demo.sql` · `docs/api/socle.md` · `README.md` (mise à jour)
**À coder :**
- Départements Production et Atelier (parent : Production), avec leurs managers.
- Utilisateurs : Rasoa (manager Production), Rakoto (manager Atelier), Jean (Atelier), `Finance1` (FINANCE), `DG1` (DG), `Achat1` (ACHAT), `Magasinier1` (MAGASINIER). Même mot de passe de démonstration pour tous, **haché** avec `password_hash`.
- Une catégorie « Matières premières », les produits Sucre (surplus autorisé, tolérance 20 %), Lait, Ordinateur (surplus non autorisé), les fournisseurs A, B, C.
**Terminé quand :** sur une base vide, `schema_achat.sql` puis `demo.sql` s'exécutent sans erreur et chaque utilisateur de démonstration peut se connecter.

---

### 7.2 Fana : module `demande`

#### `demande/besoin-et-demande`
**Dépend de :** J1 (socle et `StockService::lire`).
**Fichiers :** `Domain/Demande/BesoinService.php`, `DemandeAchatService.php` · `Models/Demande/StatutDemandeAchatModel.php`, `DemandeAchatModel.php`, `DemandeAchatLigneModel.php` · `Controllers/Api/V1/Demande/DemandeAchatController.php` · `Config/Routes/demande.php` · `frontend/src/api/demande.js`, `stores/demande.js`, `router/modules/demande.js`, `views/demande/DemandesListe.vue`, `DemandeFormulaire.vue`, `DemandeDetail.vue`, `mocks/demande.json` · `tests/Domain/Demande/BesoinServiceTest.php`
**À coder :**
- `BesoinService::calculerQuantiteAAcheter(int $idProduit, string $besoin): string` : `max(0, besoin − (disponible − réservé + en route))` avec `StockService::lire()` (section 2 du document métier).
- `DemandeAchatService::creer(array $donnees, int $idDemandeur): int` : référence par `NumeroService::suivant('DA')`, département du demandeur copié, refus si la catégorie du produit n'est pas autorisée pour ce département, lignes à quantité 0 refusées (le produit est déjà en stock), statut `BROUILLON`.
- `soumettre(int $idDemande): void` (statut `EN_COMPARAISON`).
- Routes : `GET /demandes-achat`, `POST /demandes-achat`, `GET /demandes-achat/{id}`, `POST /demandes-achat/{id}/soumettre`.
**Terminé quand :** exemple de la farine (disponible 30, réservé 5, en route 40, besoin 100) → quantité à acheter **35** ; stock suffisant → demande refusée avec un message clair.

#### `demande/proformas`
**Dépend de :** `demande/besoin-et-demande`.
**Fichiers :** `Models/Demande/ProformaModel.php`, `ProformaLigneModel.php` · `Controllers/Api/V1/Demande/ProformaController.php` · `DemandeAchatService.php` (ajouts) · `views/demande/ProformasSaisie.vue` · tests
**À coder :**
- `DemandeAchatService::saisirProformas(int $idDemande, int $idFournisseur, int $delaiLivraison, int $delaiPaiement, array $prixParLigne): int` : prix > 0 pour **chaque ligne**, un fournisseur une seule fois par demande.
- `pretePourChoix(int $idDemande): bool` : au moins 3 proformas complets.
- Routes : `POST /demandes-achat/{id}/proformas`, `GET /demandes-achat/{id}/proformas`.
**Terminé quand :** un prix à 0, un fournisseur en double ou une ligne sans prix sont refusés ; `pretePourChoix` vaut faux avec 2 proformas et vrai avec 3.

#### `demande/comparaison`
**Dépend de :** `demande/proformas`, `montant_helper` d'Olivier.
**Fichiers :** `Domain/Demande/ComparaisonService.php` · `DemandeAchatController.php` (ajouts) · `components/demande/TableauComparaison.vue`, `views/demande/ComparaisonFournisseurs.vue` · `tests/Domain/Demande/ComparaisonServiceTest.php`
**À coder :**
- `ComparaisonService::choisirFournisseur(array $offres, string $priorite, string $seuilPct, string $seuilMontant): array` → `['choix' => idProforma, 'derogation' => bool, 'offres' => [chaque offre avec ecart_pct, ecart_montant, candidate]]` (section 5 du document métier).
- Les seuils viennent de `ParametreService::seuilEcart($idCategorie)`.
- Routes : `GET /demandes-achat/{id}/comparaison`, `POST /demandes-achat/{id}/choix` (enregistre `id_proforma_choisi`, `derogation`, `commentaire_choix`).
**Terminé quand :** les tests reproduisent : exemple A/B/C (le système propose B, dérogation vraie) ; priorité urgente (livraison d'abord) ; écart de 0,5 % mais 600 000 Ar → offre non candidate ; égalités.

#### `demande/chaine-validation`
**Dépend de :** `demande/comparaison`, `HierarchieService::superieurDe`.
**Fichiers :** `Domain/Demande/ChaineValidationService.php` · `DemandeAchatService.php` (ajout) · `Models/Demande/EtapeValidationModel.php` · `components/demande/ChaineValidation.vue` · tests
**À coder :**
- `ChaineValidationService::construireChaine(int $idDemandeur, string $montant, bool $derogation): array` (section 3.2 du document métier).
- `DemandeAchatService::lancerValidation(int $idDemande): void` : montant lu dans la vue `v_proforma_total`, dérogation si le choix n'est pas le moins cher, enregistrement des étapes, première étape activée (`date_reception_etape`), statut `EN_VALIDATION`, notification au premier validateur.
- Route : `POST /demandes-achat/{id}/lancer-validation`.
**Terminé quand :** les cinq cas de l'exemple passent : Jean 500 000 Ar → Rakoto, Finance ; Jean 5 000 000 → Rakoto, Rasoa, Finance ; Jean 15 000 000 → + DG ; dérogation → + DG ; Rakoto lui-même 5 000 000 → Rasoa, Finance.

#### `demande/decision-etape`
**Dépend de :** `demande/chaine-validation`, J1 (notifications, audit).
**Fichiers :** `Domain/Demande/ValidationService.php`, `SuiviValidation.php` · `Controllers/Api/V1/Demande/ValidationController.php` · `views/demande/MesValidations.vue` · tests
**À coder :**
- `ValidationService::deciderEtape(int $idEtape, int $idUtilisateur, string $decision, ?string $commentaire): void` : demande `EN_VALIDATION`, étape encore `EN_ATTENTE` (sinon 409 « déjà traité »), étapes précédentes validées, utilisateur ≠ demandeur, utilisateur autorisé (validateur attendu, rôle attendu ou cible d'escalade), commentaire obligatoire en cas de refus, mise à jour **conditionnelle** (le premier qui décide l'emporte). Après la dernière validation : statut `VALIDEE` et `Events::trigger('demande.validee', $idDemande)` ; après un refus : statut `REJETEE` et `Events::trigger('demande.rejetee', $idDemande)` ; notifications et audit.
- `SuiviValidation implements Surveillable` : étapes actives des demandes `EN_VALIDATION` (délai 24 h ou 120 h selon la priorité, paramètres `DELAI_VALIDATION_*`).
- Routes : `GET /validations/a-traiter` (triées par priorité puis par date), `POST /validations/{idEtape}/decision`.
**Terminé quand :** deux décisions simultanées donnent un seul gagnant et un 409 ; le demandeur ne peut pas se valider ; un refus sans commentaire est refusé.

#### `demande/contacts-externes`
**Dépend de :** `demande/chaine-validation`.
**Fichiers :** `Domain/Demande/DemandeAchatService.php` (ajouts) · tests
**À coder (les fonctions que les autres modules appellent) :**
- `creerRegularisation(int $idRetour, int $idProduit, string $quantite, int $idFournisseur, string $prixUnitaire, int $idUtilisateur): int` : demande avec un seul proforma (exception à la règle des 3 fournisseurs), lien `id_retour_origine`, puis `lancerValidation`.
- `creerBrouillon(int $idProduit, string $quantite, string $priorite, string $motif, int $idUtilisateur): int` (« commander ailleurs »).
- `marquerCommandee(int $idDemande): void` (appelée par Aristide après la création du BC) et `cloturer(int $idDemande): void`.
**Terminé quand :** chaque fonction a un test, et leurs signatures correspondent exactement à `ARCHITECTURE.md` (section 4.2).

---

### 7.3 Aristide : module `commande`

#### `commande/tolerance` (petite, à faire en premier : Mino en dépend)
**Dépend de :** `socle/catalogue`.
**Fichiers :** `Domain/Commande/ToleranceService.php` · `tests/Domain/Commande/ToleranceServiceTest.php`
**À coder :** `ToleranceService::maxAccepte(int $idProduit, string $commande): string` : la commande si le surplus n'est pas autorisé, sinon `commande × (1 + tolérance ÷ 100)`. C'est la **seule** règle de tolérance du projet.
**Terminé quand :** sucre, 10 t, tolérance 20 % → `12.000` ; ordinateur (surplus non autorisé), 10 → `10.000`.

#### `commande/bon-commande`
**Dépend de :** J1 (socle, `deplacer`), `demande/contacts-externes`.
**Fichiers :** `Domain/Commande/BonCommandeService.php` · `Models/Commande/BonCommandeModel.php`, `BonCommandeLigneModel.php` · `Controllers/Api/V1/Commande/BonCommandeController.php` · `Config/Routes/commande.php` · `frontend/src/api/commande.js`, `stores/commande.js`, `router/modules/commande.js`, `views/commande/BonsCommandeListe.vue`, `BonCommandeDetail.vue`, `mocks/commande.json` · tests
**À coder :**
- `BonCommandeService::creerDepuisDemande(int $idDemande, int $idUtilisateur): int` : demande `VALIDEE` exigée ; fournisseur, **prix** et délai de paiement **copiés** du proforma choisi ; `date_promise` = aujourd'hui + délai de livraison ; `StockService::deplacer(produit, null, 'EN_ROUTE', quantité, 'BC', idBc, utilisateur)` pour chaque ligne ; `DemandeAchatService::marquerCommandee()` ; le tout dans une transaction.
- `aLigneOuverte(int $idBc): bool`, `majStatutBc(int $idBc): void`, `cloturerSiTermine(int $idBc): void` (toutes les lignes non ouvertes **et** toutes les factures payées ou annulées → BC clôturé puis `DemandeAchatService::cloturer`).
- Routes (rôle ACHAT) : `GET /bons-commande`, `POST /bons-commande` (depuis une demande validée), `GET /bons-commande/{id}`.
**Terminé quand :** exemple du sucre : après création du BC, « en route » du sucre vaut 10 et le prix du BC reste celui du proforma même si le proforma est modifié ensuite.

#### `commande/livraison-retour` : BL et bons de retour
**Dépend de :** `commande/bon-commande`, `commande/tolerance`, `demande/contacts-externes`.
**Fichiers :** `Domain/Commande/ReceptionService.php` (partie livraison), `RetourService.php`, `SuiviRetour.php` · `Models/Commande/BonLivraisonModel.php`, `BonLivraisonLigneModel.php`, `BonRetourModel.php`, `SurplusConserveModel.php` · `Controllers/Api/V1/Commande/BonLivraisonController.php`, `BonRetourController.php` · `views/commande/BonLivraisonFormulaire.vue`, `BonsRetourListe.vue`, `BonRetourDetail.vue` · tests
**À coder :**
- `ReceptionService::saisirLivraison(int $idBc, string $refFournisseur, string $dateLivraison, array $lignes, int $idUtilisateur): int` : un BL se saisit une seule fois, ses lignes appartiennent au BC.
- `RetourService::creerRetour(int $idBrLigne, string $quantite, string $motif): int` : `date_limite` = réception + délai de retour du fournisseur (demain si la date est déjà passée), statut `PROPOSE`.
- `accepterRetour(int $idRetour, string $dateEnlevementPrevue, int $idUtilisateur): void`, `confirmerEnlevement(int $idRetour, int $idUtilisateur): void` (`deplacer(produit, 'A_RETOURNER', null, ...)`, statut `CLOTURE`), `garderSurplus(int $idRetour, int $idUtilisateur): void` (appelle `DemandeAchatService::creerRegularisation`, crée `surplus_conserve`, retour `REFUSE`), `deciderRetourEnRetard(int $idRetour, string $decision, ?string $commentaire, ?string $nouvelleDate, int $idUtilisateur): void` (relancer, à nos frais, garder, rebut), `surDemandeValidee(int $idDemande): void` (le surplus passe de `A_RETOURNER` à `DISPONIBLE`, `surplus_conserve` confirmé), `surDemandeRejetee(int $idDemande): void` (retour `ACCEPTE`, notification Achat et Magasinier).
- `SuiviRetour implements Surveillable`.
- Routes : `POST /bons-livraison`, `GET /bons-livraison`, `GET /bons-retour`, `POST /bons-retour/{id}/accepter`, `/confirmer-enlevement`, `/garder`, `/decider`.
**Terminé quand :** un BL en double est refusé ; le rebut exige un commentaire ; le scénario « surplus gardé puis demande validée » fait passer 6 t de `A_RETOURNER` à `DISPONIBLE`.

#### `commande/reception`
**Dépend de :** `commande/livraison-retour`, J1 (`deplacer`), `stock/quarantaine` (`creerLot`).
**Fichiers :** `Domain/Commande/ReceptionService.php` (suite) · `Models/Commande/BonReceptionModel.php`, `BonReceptionLigneModel.php` · `Controllers/Api/V1/Commande/BonReceptionController.php` · `components/commande/LigneReception.vue`, `RepartitionQuantites.vue`, `views/commande/BonReceptionFormulaire.vue` · `tests/Domain/Commande/ReceptionServiceTest.php`
**À coder :**
- `ReceptionService::saisirBrouillon(int $idBl, array $lignes, int $idMagasinier): int` : un BR par BL ; chaque ligne répartit la quantité reçue en acceptée, quarantaine, refusée qualité, refusée surplus (la somme doit être égale à la quantité reçue).
- `validerReception(int $idBr, int $idUtilisateur): void` : algorithme de la section 7.5 du document métier, dans **une seule transaction** : contrôle de tolérance avec `ToleranceService`, mouvements via `deplacer`, `QuarantaineService::creerLot`, `RetourService::creerRetour` (un par motif), clôture des lignes sans reliquat, mise à jour du statut du BC.
- `accepterApresQuarantaine(int $idBcLigne, string $quantite, int $idUtilisateur): string` : contrôle de tolérance, met à jour le cumul accepté et le statut de la ligne, renvoie la part « en route » (appelée par Mino).
- Routes (rôle MAGASINIER) : `POST /bons-reception`, `POST /bons-reception/{id}/valider`, `GET /bons-reception/{id}`.
**Terminé quand :** les tests reproduisent les trois exemples du document : **sucre** (reçu 20, accepté 12, refusé qualité 2, refusé surplus 6 → disponible 12, en route 0, à retourner 8, deux bons de retour) ; **sacs** (commandé 100, accepté 95, refusé 3 → disponible 95, en route 5, à retourner 3) ; **dépassement** de la tolérance → refus du BR.

#### `commande/reliquat`
**Dépend de :** `commande/reception`.
**Fichiers :** `Domain/Commande/ReliquatService.php`, `SuiviReliquat.php` · `Controllers/Api/V1/Commande/ReliquatController.php` · `views/commande/ReliquatsListe.vue` · tests
**À coder :**
- `ReliquatService::deciderReliquat(int $idBcLigne, string $decision, ?string $commentaire, ?string $nouvelleDate, int $idUtilisateur): void` : `RELANCER` (refusé quand `nb_relances` atteint le paramètre `MAX_RELANCES`), `ANNULER_RESTE`, `COMMANDER_AILLEURS` (annule le reste, puis `DemandeAchatService::creerBrouillon`).
- `annulerReste(int $idBcLigne): void` : `deplacer(produit, 'EN_ROUTE', null, reliquat, 'RELIQUAT_ANNULE', ...)`, ligne `CLOTUREE`, `majStatutBc`.
- `SuiviReliquat implements Surveillable` (début : dernier BR de la ligne, limite : `date_promise`).
- Routes : `GET /reliquats`, `POST /reliquats/{idBcLigne}/decision`.
**Terminé quand :** exemple 100 commandés, 70 acceptés, `nb_relances` = 2 → « relancer » refusé, « annuler » libère 300 000 Ar et « en route » baisse de 30.

---

### 7.4 Mino : module `stock`

#### `stock/deplacer` (à faire en premier : toute l'équipe en dépend)
**Dépend de :** le squelette (et `socle/base-api` pour l'exception).
**Fichiers :** `Domain/Stock/StockService.php` · `Models/Stock/StockModel.php`, `MouvementStockModel.php` · `tests/Domain/Stock/StockServiceTest.php`
**À coder :**
- `StockService::deplacer(int $idProduit, ?string $source, ?string $cible, string $quantite, string $typeDocument, int $idDocument, int $idUtilisateur): void` : transaction ; retire de la source (erreur `STOCK_INSUFFISANT` si le compteur ne suffit pas) ; ajoute à la cible ; écrit une ligne dans `mouvement_stock` ; une source vide veut dire « vient de l'extérieur », une cible vide « sort du système » ; les noms de compteurs sont `DISPONIBLE`, `RESERVE`, `EN_ROUTE`, `QUARANTAINE`, `A_RETOURNER`.
- `StockService::lire(int $idProduit): array` → `disponible`, `reserve`, `en_route`, `quarantaine`, `a_retourner` et `utilisable` (= disponible − réservé + en route).
**Terminé quand :** un retrait supérieur au compteur est refusé ; si une étape échoue, ni le compteur ni le journal ne changent (annulation de la transaction) ; réservé supérieur au disponible → refus ; `lire` donne 65 pour disponible 30, réservé 5, en route 40.

#### `stock/consultation`
**Dépend de :** `stock/deplacer`.
**Fichiers :** `Controllers/Api/V1/Stock/StockController.php` · `Config/Routes/stock.php` · `frontend/src/api/stock.js`, `stores/stock.js`, `router/modules/stock.js`, `components/stock/CompteursStock.vue`, `MouvementsListe.vue`, `views/stock/StockListe.vue`, `StockProduitDetail.vue`, `mocks/stock.json`
**À coder :** routes `GET /stock`, `GET /stock/{idProduit}`, `GET /mouvements-stock?id_produit=` (filtrable par période) ; l'écran liste les cinq compteurs par produit et le détail affiche le journal.
**Terminé quand :** après un mouvement fait avec `deplacer`, la liste et le détail l'affichent.

#### `stock/reservation`
**Dépend de :** `stock/deplacer`.
**Fichiers :** `Domain/Stock/ReservationService.php` · `Models/Stock/ReservationModel.php` · `Controllers/Api/V1/Stock/ReservationController.php` · `views/stock/ReservationsListe.vue`, `ReservationFormulaire.vue` · tests
**À coder :**
- `reserver(int $idProduit, string $quantite, int $idDemandeur, ?string $motif): int` : refusé si `disponible − réservé < quantité` ; `deplacer(produit, null, 'RESERVE', ...)`.
- `liberer(int $idReservation, int $idUtilisateur): void` ; `consommer(int $idReservation, int $idUtilisateur): void` (d'abord retire du réservé, **puis** du disponible, sinon la contrainte « réservé ≤ disponible » échoue).
- Routes : `GET /reservations`, `POST /reservations`, `POST /reservations/{id}/liberer`, `POST /reservations/{id}/consommer`.
**Terminé quand :** disponible 30, réservé 5 : réserver 10 → réservé 15 ; consommer 10 → disponible 20, réservé 5 ; réserver 30 → refusé.

#### `stock/quarantaine`
**Dépend de :** `stock/deplacer`, `commande/tolerance`, `commande/reception` (`accepterApresQuarantaine`), `commande/livraison-retour` (`creerRetour`).
**Fichiers :** `Domain/Stock/QuarantaineService.php`, `SuiviQuarantaine.php` · `Models/Stock/LotQuarantaineModel.php` · `Controllers/Api/V1/Stock/QuarantaineController.php` · `views/stock/QuarantaineListe.vue` · tests
**À coder :**
- `QuarantaineService::creerLot(int $idBrLigne, int $idProduit, string $quantite, ?string $datePeremption): int` : `date_limite` = aujourd'hui + durée maximale du produit, ou la date de péremption si elle est plus proche.
- `sortir(int $idLot, int $idUtilisateur, string $decision, ?string $commentaire): void` : réservé au rôle MAGASINIER ou à la cible d'escalade ; mise à jour **conditionnelle** (lot encore `EN_COURS`) ; `REMIS_EN_STOCK` (appelle `ReceptionService::accepterApresQuarantaine`, puis `deplacer` de la quarantaine vers le disponible, puis la part « en route »), `RETOURNE` (`deplacer` vers `A_RETOURNER`, puis `RetourService::creerRetour`), `REBUT` (commentaire obligatoire, `deplacer` vers l'extérieur, perte enregistrée dans l'audit : quantité × prix du BC).
- `SuiviQuarantaine implements Surveillable`.
- Routes : `GET /quarantaine`, `POST /quarantaine/{id}/sortir`.
**Terminé quand :** exemple 5 t de sucre (4 acceptées, 1 en quarantaine) : remise en stock → disponible 5, quarantaine 0, en route 0, ligne clôturée, quantité facturable 5.

#### `stock/reclamation`
**Dépend de :** J1.
**Fichiers :** `Domain/Stock/ReclamationService.php` · `Models/Stock/ReclamationModel.php` · `Controllers/Api/V1/Stock/ReclamationController.php` · `views/stock/ReclamationsListe.vue`, `ReclamationFormulaire.vue` · tests
**À coder :**
- `ReclamationService::creer(int $idBcLigne, string $type, string $commentaire, ?string $quantite, int $idAuteur): int` (types : `DETERIORATION`, `MAUVAISE_QUALITE`, `AUTRE`) ; `changerStatut(int $idReclamation, string $statut, ?string $resolution, int $idUtilisateur): void`.
- Routes : `POST /reclamations`, `GET /reclamations`, `PATCH /reclamations/{id}`.
- Écran : depuis la commande, clic sur l'identifiant de la commande puis de la ligne, ce qui ouvre la fenêtre de réclamation (type + commentaire).
**Terminé quand :** exemple commande n° 125, ligne 2, 8 sacs déchirés → réclamation « Détérioration » enregistrée et visible dans la liste.

---

### 7.5 Toky : module `facturation` 

#### `facturation/facture`
**Dépend de :** `commande/reception` (vue `v_br_ligne_facturable`), J1.
**Fichiers :** `Domain/Facturation/FactureService.php` · `Models/Facturation/FactureModel.php`, `FactureLigneModel.php` · `Controllers/Api/V1/Facturation/FactureController.php` · `Config/Routes/facturation.php` · `frontend/src/api/facturation.js`, `stores/facturation.js`, `router/modules/facturation.js`, `components/facturation/LigneRapprochement.vue`, `views/facturation/FacturesListe.vue`, `FactureFormulaire.vue`, `FactureDetail.vue`, `mocks/facturation.json` · `tests/Domain/Facturation/FactureServiceTest.php`
**À coder :**
- `FactureService::saisir(int $idBc, string $refFournisseur, string $dateFacture, array $lignes, int $idUtilisateur): int` : échéance = date de la facture + délai de paiement du BC ; même numéro de facture pour un fournisseur refusé ; puis `rapprocherFacture`.
- `rapprocherFacture(int $idFacture): void` (section 10.2 du document métier) : produit hors commande, prix différent du BC, quantité supérieure à « facturable − déjà facturé ailleurs » → statut `BLOQUEE` avec motif, alerte au rôle ACHAT ; sinon `VALIDEE`.
- `annuler(int $idFacture, int $idUtilisateur): void`.
- Routes : `POST /factures`, `GET /factures`, `GET /factures/{id}`, `POST /factures/{id}/annuler`.
**Terminé quand :** exemple du sucre : facture de 20 t → **bloquée** ; facture corrigée de 12 t à 1 005 000 Ar → **validée**, total 12 060 000 Ar ; la même facture saisie deux fois est refusée.

#### `facturation/paiement`
**Dépend de :** `facturation/facture`, `commande/bon-commande` (`aLigneOuverte`, `cloturerSiTermine`).
**Fichiers :** `Domain/Facturation/PaiementService.php` · `Models/Facturation/PaiementModel.php` · `Controllers/Api/V1/Facturation/PaiementController.php` · `views/facturation/PaiementFormulaire.vue` · tests
**À coder :**
- `PaiementService::payerFacture(int $idFacture, string $montant, string $mode, ?string $reference, int $idUtilisateur): void` : rôle FINANCE ; facture `VALIDEE` ou `PARTIELLEMENT_PAYEE` ; si `PAIEMENT_PARTIEL_AUTORISE` vaut 0, refus tant que `BonCommandeService::aLigneOuverte()` est vrai ; montant ≤ reste à payer (vue `v_facture_solde`) ; statut `PARTIELLEMENT_PAYEE` ou `PAYEE` ; puis `BonCommandeService::cloturerSiTermine()` ; transaction et audit.
- Routes (rôle FINANCE) : `POST /factures/{id}/paiements`, `GET /factures/{id}/paiements`.
- **À ne pas faire pour l'instant** : l'interdiction « celui qui a validé la demande ne peut pas payer », tant que l'équipe ne l'a pas décidée (point ouvert 1 du document métier).
**Terminé quand :** facture de 12 060 000 Ar : 6 000 000 → partiellement payée ; 6 060 000 → payée ; 7 000 000 → refusé ; paiement avec des lignes de commande encore ouvertes → refusé.

#### `facturation/notifications-audit`
**Dépend de :** `socle/notif-audit`.
**Fichiers :** `Controllers/Api/V1/Facturation/NotificationController.php`, `AuditController.php` · `components/facturation/ListeNotifications.vue` · `views/facturation/NotificationsListe.vue`, `AuditListe.vue` · tests
**À coder :**
- Routes : `GET /notifications`, `GET /notifications/non-lues/nombre`, `POST /notifications/{id}/lue`, `POST /notifications/tout-lire` (appellent `NotificationService`, **sans écrire dans la table**) ; `GET /audit?type_cible=&id_cible=` (réservé au rôle DG).
- `ListeNotifications.vue` : la cloche du menu (avec le nombre de non lues, rafraîchi toutes les minutes), que `MainLayout.vue` d'Olivier affiche.
**Terminé quand :** une notification créée par un autre module apparaît dans la cloche et disparaît du compteur une fois lue.

#### `facturation/echeance` : rappels et escalades automatiques
**Dépend de :** `socle/notif-audit` (interface `Surveillable`) ; les quatre classes `Suivi...` arrivent avec les branches des autres (en attendant, tests avec une fausse classe).
**Fichiers :** `Domain/Facturation/EcheanceService.php` · `Models/Facturation/ExecutionTacheModel.php` · `Commands/VerifierTaches.php` · `README.md` (ligne de cron) · `tests/Domain/Facturation/EcheanceServiceTest.php`
**À coder :**
- `EcheanceService::traiterEcheance(array $element, Surveillable $source): array` (section 4 du document métier) : rappel à mi-délai si `marquerRappel` renvoie vrai (notification aux destinataires), escalade si le délai est dépassé et si `marquerEscalade` renvoie vrai (notification à la cible), audit des deux ; une limite qui est une date sans he.............................................
.ure est dépassée à minuit le lendemain ; **une transaction par élément**, une erreur n'arrête pas les autres.
- `EcheanceService::verifierTout(): array` : parcourt les classes de `Config\Achat::SURVEILLANTS` (en ignorant celles qui n'existent pas encore), enregistre l'exécution (`execution_tache` : début, fin, rappels, escalades, erreurs).
- `Commands/VerifierTaches.php` : `php spark taches:verifier`.
- Documenter le cron : `0 * * * * cd /chemin/projet/backend && php spark taches:verifier >> writable/logs/taches.log 2>&1`.
**Terminé quand :** exemple d'une étape urgente reçue lundi 8 h : rien à 19 h, rappel à 20 h, rien à 21 h, escalade mardi 8 h ; **lancer la commande deux fois de suite n'envoie qu'une seule notification**.
 
---

## 8. Mise en route : qui fait quoi, dans quel ordre

| Étape | Qui | Action |
|---|---|---|
| 1 | Olivier | Crée le dépôt GitHub avec `main` et `dev`. Invite les quatre autres. |
| 2 | Olivier | `socle/squelette` → PR → fusion dans `dev` (**J0**). |
| 3 | Olivier | Règles de protection et `CODEOWNERS` (section 6). |
| 4 | Olivier | Exécute le script de la section 9 : toutes les branches sont créées. |
| 5 | Tous | `git fetch`, puis chacun se place sur sa première sous-branche. |
| 6 | Mino, Olivier, Aristide | Commencent par `stock/deplacer`, `socle/base-api` et `commande/tolerance` (les trois dont les autres dépendent). |
| 7 | Fana, Toky | Travaillent d'abord sur leurs écrans avec les fausses données de `mocks/`, puis branchent les vraies fonctions quand J1 est dans `dev`. |
| 8 | Tous | Jalons J1 à J5 (section 4). |

---

## 9. Script de création des branches

À lancer **une seule fois, par Olivier**, depuis son dépôt cloné, après l'étape 2 (la branche `dev` contient le squelette). Testé sur un dépôt de démonstration : il crée 5 branches stables et 28 sous-branches.

**Fichier :** `creer_branches.sh` (à la racine du dépôt, à ne pas commiter après usage)

```bash
#!/usr/bin/env bash
set -euo pipefail

git checkout dev
git pull origin dev

declare -A SOUS_BRANCHES=(
  [socle]="base-api auth hierarchie-parametres catalogue notif-audit front-base ecrans-socle donnees-demo"
  [demande]="besoin-et-demande proformas comparaison chaine-validation decision-etape contacts-externes"
  [commande]="tolerance bon-commande livraison-retour reception reliquat"
  [stock]="deplacer consultation reservation quarantaine reclamation"
  [facturation]="facture paiement notifications-audit echeance"
)

for module in socle demande commande stock facturation; do
  git checkout -b "$module/stable" dev
  git push -u origin "$module/stable"
  for sujet in ${SOUS_BRANCHES[$module]}; do
    git checkout -b "$module/$sujet" "$module/stable"
    git push -u origin "$module/$sujet"
  done
done

git checkout dev
echo "Branches créées :"
git branch -r | sed 's#origin/##' | sort
```

Lancement : `chmod +x creer_branches.sh && ./creer_branches.sh`

---

## 10. Résumé en une page

| Question | Réponse |
|---|---|
| Où est la version stable ? | `dev` (puis `main` à la fin) |
| Où je travaille ? | Dans ma sous-branche `<module>/<sujet>` |
| Où va mon travail terminé ? | PR vers `<module>/stable` (squash) |
| Quand j'entre dans `dev` ? | Quand ma branche `stable` respecte la section 5 : PR vers `dev` |
| Qui relit ? | Une autre personne (tableau de la section 2) |
| Je veux changer la base de données ? | Je demande à Olivier |
| Je veux modifier le fichier d'un autre ? | Je demande à son propriétaire |
| Un conflit sur un fichier qui n'est pas à moi ? | Je m'arrête et je demande |
| Il me manque une fonction d'un autre module ? | Je code contre sa signature (`ARCHITECTURE.md`, 4.2) |
