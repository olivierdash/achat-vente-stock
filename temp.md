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