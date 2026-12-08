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


### commande pour moi 
dans le backend execute ``composer install`` et dans le front c'est ``npm install -g npm@12.2.3``

et voici pour les tests dans backend `l/backend#./vendor/bin/phpunit --no-coverage tests/Domain/Facturation/FactureServiceTest.php` pour les prochains test c'est seulement 
`./vendor/bin/phpunit --no-coverage`

Ordre de débogage dans le cas d'un problème technique 
```bash
root@f34713c13d18:/etc/apache2# cd sites-available/
root@f34713c13d18:/etc/apache2/sites-available# ls
000-default.conf  default-ssl.conf
root@f34713c13d18:/etc/apache2/sites-available# nano 000-default.conf
root@f34713c13d18:/etc/apache2/sites-available# ls
000-default.conf  default-ssl.conf
root@f34713c13d18:/etc/apache2/sites-available# nano 000-default.conf

<Directory /var/www/html/backend/public>
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
<VirtualHost *:80>
        # The ServerName directive sets the request scheme, hostname and port that
        # the server uses to identify itself. This is used when creating
        # redirection URLs. In the context of virtual hosts, the ServerName
        # specifies what hostname must appear in the request's Host: header to
        # match this virtual host. For the default virtual host (this file) this
        # value is not decisive as it is used as a last resort host regardless.
        # However, you must set it for any further virtual host explicitly.
        #ServerName www.example.com

        ServerAdmin webmaster@localhost
        DocumentRoot /var/www/html/backend/public

        # Available loglevels: trace8, ..., trace1, debug, info, notice, warn,
        # error, crit, alert, emerg.
        # It is also possible to configure the loglevel for particular
        # modules, e.g.
        #LogLevel info ssl:warn

        ErrorLog ${APACHE_LOG_DIR}/error.log
        CustomLog ${APACHE_LOG_DIR}/access.log combined

        # For most configuration files from conf-available/, which are
        # enabled or disabled at a global level, it is possible to
        # include a line for only one particular virtual host. For example the
        # following line enables the CGI configuration for this host only
        # after it has been globally disabled with "a2disconf".
        #Include conf-available/serve-cgi-bin.conf
</VirtualHost>


root@f34713c13d18:/etc/apache2/sites-available# a2enmode rewrite
bash: a2enmode: command not found
root@f34713c13d18:/etc/apache2/sites-available# a2enmod rewrite
Module rewrite already enabled
root@f34713c13d18:/etc/apache2/sites-available# apachectl -t && apachectl -k graceful
AH00558: apache2: Could not reliably determine the server's fully qualified domain name, using 172.20.0.3. Set the 'ServerName' directive globally to suppress this message
Syntax OK
AH00558: apache2: Could not reliably determine the server's fully qualified domain name, using 172.20.0.3. Set the 'ServerName' directive globally to suppress this message
```

### Suite du débogage Docker / API (8 décembre 2026)

#### 1. Démarrer et vérifier Vite

Vite écoute sur le port **3000 dans le conteneur**. Le port publié sur Windows doit donc être `3010:3000` dans `docker-compose.yml`.

Si `docker port frontendAVS` affiche encore `3001/tcp -> ...:3010`, le conteneur utilise une ancienne configuration. Depuis le dossier qui contient `docker-compose.yml`, recréer le service :

```powershell
docker compose up -d --force-recreate javascript-module
docker port frontendAVS
```

Résultat attendu : `3000/tcp -> 0.0.0.0:3010`.

Vérifier la page Vite :

```powershell
curl.exe -i http://localhost:3010/
```

La réponse attendue est `HTTP 200`. Dans le conteneur `frontendAVS`, le port interne à tester est **3000**, jamais 3010 :

```powershell
docker exec -u0 -it frontendAVS sh
```

Puis, dans ce conteneur :

```sh
curl -i http://localhost:3000/
curl -i http://app:80/api/v1/factures
curl -i http://localhost:3000/api/v1/factures
```

`/api/v1/factures` est en minuscules. Ne pas tester `localhost:3000` depuis `backendAVS` : Vite tourne dans `frontendAVS`.

#### 2. Corriger l'accès Apache à CodeIgniter

Le premier `403 Forbidden` venait du VirtualHost Apache : il pointait vers `/var/www/html/public`, dossier absent dans le dépôt. L'entrée publique réelle est `backend/public/index.php`.

Dans `/etc/apache2/sites-available/000-default.conf`, utiliser :

```apache
DocumentRoot /var/www/html/backend/public

<Directory /var/www/html/backend/public>
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
```

`mod_rewrite` était déjà actif (`a2enmod rewrite` l'a confirmé ; `a2enmode` était une faute de frappe). Vérifier et recharger Apache :

```sh
apachectl -t
apachectl -k graceful
```

`Syntax OK` confirme la syntaxe. L'avertissement `AH00558` au sujet de `ServerName` n'est pas bloquant.

#### 3. Corriger la connexion de l'API à MySQL

La configuration CodeIgniter utilisait `localhost` et une base vide, alors que Compose fournit les variables `mysql_host`, `mysql_username`, `mysql_password`, `mysql_db` et `mysql_port`.

`backend/app/Config/Database.php` lit maintenant ces variables pour la connexion `default`. La configuration SQLite `tests` reste séparée. Après cette correction, l'appel dans `backendAVS` :

```sh
curl -i http://localhost/api/v1/factures
```

a répondu `HTTP 200` avec une liste JSON. La route et le proxy sont donc atteignables ; avant cette correction, l'API répondait `500`.

#### 4. Lire les erreurs au bon endroit

- `HTTP 403` Apache : vérifier le `DocumentRoot` et le bloc `<Directory>`.
- `HTTP 500` avec en-têtes Apache/PHP : Apache a atteint CodeIgniter ; lire l'erreur applicative et la connexion DB.
- `ERR_EMPTY_RESPONSE` sur `localhost:3010` : vérifier le mapping effectif avec `docker port frontendAVS`; un ancien conteneur peut encore publier `3010 -> 3001`.
- Le fichier `backend/writable/logs/log-2026-12-08.log` consulté pendant ce débogage était ancien (dernière modification à 20:02) et contenait des traces PHPUnit/SQLite, pas l'erreur web la plus récente.

#### 5. État des tests et persistance

Le `200` de `GET /api/v1/factures` valide l'accès HTTP et la lecture de la liste, **pas** le scénario complet de `FactureServiceTest.php`. Les tests d'intégration ont été bloqués par leur garde de sécurité : la base configurée était `:memory:` alors que le test exige une base dédiée dont le nom finit par `_test`. Les traces précédentes indiquaient aussi l'absence de tables dans SQLite. Créer/configurer une base de test dédiée et y installer le schéma avant de relancer :

```sh
cd /var/www/html/backend
./vendor/bin/phpunit --no-coverage tests/Domain/Facturation/FactureServiceTest.php
```

Ne pas contourner la garde et ne pas lancer le test sur la base de développement : il vide les tables de test.

Les modifications Apache faites avec `nano` dans le conteneur sont temporaires et seront perdues si le conteneur est recréé. Pour les conserver, monter un fichier VirtualHost depuis le dépôt ou les intégrer dans l'image Docker.

#### 6. Extensions VS Code dans le volume `extension`

Le Dev Container s'attache au service `app` (voir `.devcontainer/devcontainer.json`). Ce service monte le sous-volume `extension/php` dans `/root/.vscode-server/extensions`; le service `javascript-module` monte `extension/javascript`, mais VS Code n'est pas attaché à ce service. Un volume monté dans un conteneur n'active pas automatiquement ses extensions dans un autre.

Aucune fusion des deux sous-volumes n'a été appliquée. Pour réutiliser les extensions déjà installées, il faudra soit réunir les dossiers d'extensions dans un même sous-volume monté par `app`, soit faire ouvrir VS Code dans le service qui contient `extension/javascript`. Un simple changement du port Vite ne change pas le conteneur où VS Code charge les extensions.