# Module Achat, Réception et Stock (version 3)

> Document de référence du module Achat. Il remplace les versions précédentes et correspond au schéma **schema_achat.sql** (MySQL 8).
> Chaque partie suit le même schéma : **Définition → Exemple chiffré → Utilité dans le projet**.
> Principe général : **le système calcule, alerte et propose ; une personne décide** (validation, retour, rebut, annulation d'un reliquat).
> Tout ce qui est marqué *(configurable)* est un paramètre modifiable, pas du code.

---

## 0. Vue d'ensemble

```mermaid
flowchart TD
    A[Besoin d'un produit] --> B{Stock utilisable suffisant ?}
    B -- Oui --> Z[Pas de demande d'achat]
    B -- Non --> C[Demande d'achat : quantité manquante]
    C --> D[Priorité : normale ou urgente]
    D --> E[Saisie de 3 proformas minimum]
    E --> F[Le système propose un fournisseur]
    F --> G[Calcul du circuit de validation]
    G --> H[Validations dans l'ordre, avec rappels et escalades]
    H -- Refus --> X[Demande rejetée]
    H -- Tout validé --> I[Bon de commande - BC]
    I --> J[Livraison : BL saisi]
    J --> K[Comptage : BR saisi]
    K --> L{Contrôle qualité}
    L -- Accepté --> M[Stock disponible]
    L -- Douteux --> N[Quarantaine]
    L -- Refusé ou surplus refusé --> O[À retourner + bon de retour]
    M --> P[Facture + rapprochement à trois]
    P --> Q[Paiement par la Finance]
    Q --> R[Réclamation possible]
```

**En une phrase :** on n'achète que ce qui manque, on compare au moins 3 fournisseurs, on fait valider selon le montant, on contrôle ce qu'on reçoit, et on ne paie que ce qui est accepté.

**Contexte technique :**
- Le module Achat est **autonome** : base **MySQL**, back-end **CodeIgniter**, front **Vue.js**.
- Il ne se connecte pas au module RH. Il **reprend seulement la même logique de hiérarchie** (départements, managers).
- **Un seul entrepôt**. Les **ventes** ne sont pas traitées ici (voir section 15).

---

## 1. Organisation : hiérarchie et rôles

**Définition simple :** le module a besoin de savoir *qui est le chef de qui* et *qui a quelle fonction*.

> **Chef de service, direction** : vient de la hiérarchie des départements (le *manager* du département).
> **Rôle** : une fonction transversale du module (Finance, Direction générale, Achat, Magasinier).

| Notion | Où elle est stockée |
|---|---|
| Hiérarchie | `departement.id_departement_parent` + `departement.id_manager` |
| Rôle (un seul par utilisateur) | `utilisateur.id_role` : EMPLOYE, ACHAT, FINANCE, DG, MAGASINIER |
| Département d'un utilisateur | `utilisateur.id_departement` |
| Employé parti | `utilisateur.actif = faux` (on ne supprime pas, pour garder l'historique) |

Un manager peut avoir n'importe quel rôle : être chef d'un département **et** magasinier est possible, car être chef ne vient pas du rôle.

**Exemple :**

| Département | Parent | Manager |
|---|---|---|
| Production | (aucun) | Rasoa |
| Atelier | Production | Rakoto |

Jean travaille à l'Atelier. Son chef de service est Rakoto, sa direction est Rasoa.

**Trouver le supérieur d'un utilisateur** (utilisé pour la validation et l'escalade) :

```
FONCTION superieur_de(utilisateur)
1. dept ← département de utilisateur ; compteur ← 0
2. TANT QUE dept existe ET compteur < 10 :
       m ← manager de dept
       SI m existe ET m ≠ utilisateur ET m est actif ALORS retourner m
       dept ← département parent de dept ; compteur ← compteur + 1
3. retourner un utilisateur actif de rôle DG (sinon : vide)
FIN
```

La limite de 10 niveaux évite une boucle infinie si la hiérarchie est mal saisie.

---

## 2. Besoin et stock utilisable

**Définition simple :** avant toute demande d'achat, le système calcule ce qu'on peut **vraiment utiliser**, et n'achète que la différence.

> **Quantité réservée** : stock encore présent mais déjà promis (par exemple à la production).
> **En route** : quantité commandée à un fournisseur et pas encore reçue.

```
Stock utilisable = Disponible − Réservé + En route
Quantité à acheter = Besoin − Stock utilisable
(si le résultat est ≤ 0 → pas de demande d'achat)
```

Les produits en **quarantaine** ne comptent pas : ils existent, mais on ne peut pas les utiliser.

**Exemple :** la production a besoin de 100 sacs de farine.

| Élément | Quantité | Compté ? |
|---|---|---|
| Disponible | 30 | +30 |
| Quarantaine | 10 | Non |
| Réservé | 5 | −5 |
| En route | 40 | +40 |

Stock utilisable = 30 − 5 + 40 = 65. On achète 100 − 65 = **35 sacs**.

**Utilité dans le projet :** fonction appelée à chaque nouvelle demande. Une ligne de demande n'existe que si la quantité à acheter est **supérieure à 0**.

**Qui peut demander quoi :** chaque département ne demande que les catégories de produits qui lui sont autorisées (Production et Achat : matières premières ; Informatique : matériel informatique).

---

## 3. Demande d'achat et circuit de validation

**Définition simple :** la **demande d'achat** est le dossier d'un besoin, avec ses lignes de produits, ses proformas et ses étapes de validation.

> **Proforma** : aperçu de la future facture, envoyé par un fournisseur avant la commande.

### 3.1 Qui valide ?

Règles :
1. Le **montant** décide combien de niveaux valident, et les validations **s'additionnent**.
2. La **Finance** vérifie **toujours** le budget.
3. Le **demandeur ne valide jamais sa propre demande**.
4. Si le fournisseur choisi n'est pas le moins cher (**dérogation**), la **Direction générale** valide aussi.
5. La **priorité ne change pas** qui valide ; elle change l'ordre et la vitesse (section 4).

| Montant *(seuils configurables, exemples)* | Validateurs, dans l'ordre |
|---|---|
| Jusqu'à 1 000 000 Ar | Chef de service → Finance |
| 1 000 001 à 10 000 000 Ar | Chef de service → Direction du demandeur → Finance |
| Plus de 10 000 000 Ar | Chef de service → Direction du demandeur → Finance → DG |
| Dérogation (quel que soit le montant) | + DG |

### 3.2 Construire la chaîne

La chaîne est calculée **une seule fois**, après le choix du fournisseur (c'est lui qui donne le montant), puis **enregistrée** : si un manager part en cours de route, la chaîne ne change pas et on garde la preuve de qui devait valider.

```
FONCTION construire_chaine(demandeur, montant, derogation)
1. nb_niveaux ← 1, ou 2 si montant > SEUIL_DIRECTION
2. managers ← liste vide ; dept ← département du demandeur ; compteur ← 0
3. TANT QUE dept existe ET taille(managers) < nb_niveaux ET compteur < 10 :
       m ← manager de dept
       SI m existe ET m actif ET m ≠ demandeur ET m pas déjà dans managers ALORS ajouter m
       dept ← département parent ; compteur ← compteur + 1
4. chaîne ← managers, puis une étape « rôle FINANCE »
5. SI montant > SEUIL_DG OU derogation OU managers est vide ALORS ajouter une étape « rôle DG »
6. retourner chaîne
FIN
```

Cas traités : demandeur qui est son propre manager (on le saute), même manager à deux niveaux (compté une fois), département sans manager (on monte), demandeur tout en haut (la DG valide).

**Exemple :** Jean (Atelier) demande 5 000 000 Ar → Rakoto → Rasoa → Finance. Si **Rakoto** fait la même demande : Rasoa → Finance.

Une étape confiée à un **rôle** (Finance, DG) peut être validée par **n'importe quel utilisateur actif de ce rôle**, sauf le demandeur.

### 3.3 Décider une étape

- Seule l'**étape active** (la plus petite non décidée) accepte une décision.
- **Le premier qui décide l'emporte** : si le validateur et son supérieur (après escalade) répondent en même temps, le second reçoit « déjà traité ».
- Un **refus exige un commentaire**. Il rejette toute la demande.
- À la dernière validation, la demande passe à **VALIDEE** et le BC peut être créé.

---

## 4. Priorité, file d'attente, délais et tâche automatique

**Définition simple :** la **priorité** (normale ou urgente) décide de **l'ordre de traitement**, du **critère de choix du fournisseur** (section 5) et du **délai de réponse**.

**File d'attente de chaque validateur :** priorité (urgente d'abord), puis date (la plus ancienne d'abord).

**Délai de réponse par validateur** *(configurable)* : urgente 24 h, normale 120 h (5 jours). Les délais comptent en **heures réelles** (week-ends compris) ; un calendrier de jours ouvrés pourra s'ajouter plus tard.

**Quand le délai est dépassé :** le système **n'approuve ni ne rejette** automatiquement.
1. À **mi-délai** : un **rappel** est envoyé.
2. **Délai dépassé** : une **escalade** alerte le supérieur, qui peut décider à la place. Pour l'étape Finance, l'escalade va à la DG.

**Exemple :** étape urgente reçue lundi 8 h.

| Heure | Action |
|---|---|
| Lundi 20 h | Rappel (mi-délai = 12 h) |
| Mardi 8 h | Escalade vers le supérieur |

### La commande automatique

La commande `php spark taches:verifier` est lancée **toutes les heures** (cron). Elle sert aussi aux reliquats, retours et quarantaines (sections 7 et 8) :

| Élément surveillé | Début | Limite | Rappel à | Escalade vers |
|---|---|---|---|---|
| Étape de validation | Étape devenue active | Début + 24 h ou 120 h | Validateur (ou rôle) | Supérieur du validateur (DG pour Finance) |
| Reliquat | Dernier BR de la ligne | Date promise | Rôle ACHAT | Supérieur de l'émetteur du BC |
| Bon de retour | Création | Date limite de retour | Rôles ACHAT et MAGASINIER | Supérieur du magasinier |
| Quarantaine | Entrée du lot | Date limite | Rôle MAGASINIER | Supérieur du magasinier |

Règles de sûreté :
- **Pas de rappel en double** : chaque élément porte un indicateur « rappel envoyé » et une date d'escalade ; la mise à jour est conditionnelle, donc deux exécutions simultanées ne notifient qu'une fois.
- **Une transaction par élément** : une erreur sur une ligne n'annule pas les autres.
- Chaque exécution est **enregistrée** (début, fin, nombre de rappels, d'escalades, d'erreurs).
- Une limite qui est une **date sans heure** compte comme dépassée à minuit le lendemain.

---

## 5. Comparer les fournisseurs (minimum 3)

Les **3 critères d'une offre** (définis par la **Finance**) : prix, délai de livraison, délai de paiement.
Règles de saisie : au moins **3 fournisseurs différents** (un même fournisseur ne compte qu'une fois), un **prix jamais à 0**, un prix pour **chaque ligne**. Les proformas d'une demande portent sur un **seul fournisseur chacun** ; un besoin qui concerne deux fournisseurs devient **deux demandes**.

### 5.1 Calculer l'écart de prix

On compare toujours au **moins cher** :

```
écart en montant = prix de l'offre − prix le moins cher
écart en %       = écart en montant ÷ prix le moins cher × 100
```

Exemple : A = 2 000 000 Ar, B = 2 030 000 Ar → écart 30 000 Ar → 30 000 ÷ 2 000 000 = 0,015 → **1,5 %**.

### 5.2 Les deux seuils

Une offre est **candidate** (équivalente en prix) seulement si elle respecte **les deux** limites :
- écart en % ≤ seuil *(configurable, 1 % par défaut)* ;
- écart en montant ≤ seuil *(configurable, 500 000 Ar par défaut)*.

Pourquoi deux seuils : 1 % de 2 milliards, ce sont 20 000 000 Ar, un écart énorme. Les seuils peuvent être **remplacés par catégorie de produits**.

### 5.3 Départage

Le moins cher reste candidat ; il ne gagne pas d'office.

| Priorité | Règle de choix |
|---|---|
| **Normale** | Parmi les offres candidates : livraison la plus rapide, puis paiement le plus tardif. Si une seule est candidate, elle gagne. |
| **Urgente** | L'offre à la livraison la plus rapide (puis prix le plus bas, puis paiement le plus tardif). |

Si le choix n'est pas l'offre la moins chère, c'est une **dérogation** : la DG valide.

**Exemple** (seuils 1 % et 500 000 Ar, priorité normale) :

| Fournisseur | Prix | Écart % | Écart Ar | Candidat ? | Livraison |
|---|---|---|---|---|---|
| A | 2 000 000 Ar | 0 % | 0 | Oui | 10 jours |
| B | 2 010 000 Ar | 0,5 % | 10 000 | Oui | 3 jours |
| C | 2 100 000 Ar | 5 % | 100 000 | Non | 1 jour |

C est écarté (trop cher). B livre plus vite que A : **le système propose B**, et la DG valide la dérogation.

```
FONCTION choisir_fournisseur(offres, priorité, seuil_pct, seuil_montant)
1. SI priorité = urgente ALORS
       choix ← offre à la livraison la plus rapide (puis prix, puis paiement)
   SINON
       prix_min ← prix de l'offre la moins chère
       candidates ← offres dont écart_% ≤ seuil_pct ET écart_montant ≤ seuil_montant
       choix ← candidate à la livraison la plus rapide (puis paiement le plus tardif)
2. derogation ← (choix n'est pas l'offre la moins chère)
3. retourner choix, derogation
FIN
```

### 5.4 Aider la direction à décider

La DG a le dernier mot. Le système affiche pour chaque fournisseur la différence de **prix (en % et en montant total)**, de **livraison** et de **paiement**. Exemple : 2 Ar d'écart par unité font 20 Ar pour 10 unités, mais **2 milliards Ar** pour un milliard d'unités.

---

## 6. Bon de commande et documents

| Étape | Document | Explication | Qui |
|---|---|---|---|
| 1 | **BC** (bon de commande) | « Nous commandons » | Nous |
| 2 | **BL** (bon de livraison) | Quantité **annoncée** par le fournisseur | Saisi chez nous, d'après le fournisseur |
| 3 | **BR** (bon de réception) | Quantité **comptée, acceptée, refusée** | Magasinier |
| 4 | **Facture** | « Vous me devez cette somme » | Fournisseur |
| 5 | **Paiement** | Règlement de ce qui est accepté | Finance |

**Ordre : BC → BL → BR → facture → paiement.**

- Le **BC** est créé seulement à partir d'une demande **VALIDEE** ; il **copie le prix et le délai de paiement** du proforma choisi, pour qu'une correction ultérieure ne change pas un prix déjà commandé.
- Le **BL** garde la parole du fournisseur, le **BR** garde notre constat : deux documents séparés. Un BR est toujours lié à un BL.
- La **facture** est comparée au **BR** (ce qu'on a accepté), jamais au BL.

---

## 7. Réception : surplus, retour et reliquat

> **Reliquat (reste à livrer)** : commandé mais pas encore accepté.
> **Surplus** : reçu en plus de la commande.
> **Bon de retour** : renvoi au fournisseur de ce qu'on refuse.

À la réception, **chaque quantité reçue a une destination** : acceptée, quarantaine, refusée pour qualité ou refusée pour surplus. La somme doit être égale à la quantité reçue (contrôle automatique).

### 7.1 Surplus et tolérance

Chaque produit a deux champs : **surplus autorisé** (oui/non) et **tolérance en %** *(configurable)*.

**Exemple :** commande de 10 t de sucre, tolérance 20 %. On reçoit 20 t, dont 2 t refusées pour la qualité.

| Étape | Calcul | Résultat |
|---|---|---|
| Maximum accepté | 10 × 1,20 | 12 t |
| Reçu moins refusé qualité | 20 − 2 | 18 t |
| **Accepté** | le plus petit des deux | **12 t** |
| Refusé pour surplus | 18 − 12 | 6 t |
| **À retourner au total** | 6 + 2 | **8 t** |

On paie **12 t**. Les 8 t refusées font **deux bons de retour** (un par motif).

### 7.2 Que fait le magasinier du surplus ?

| Décision | Conséquence |
|---|---|
| **Accepter le retour** | Les produits vont dans « à retourner », **sans facture** |
| **Garder** (refuser le retour) | C'est un **nouvel achat** : le système crée une **demande de régularisation** qui suit le circuit de validation selon le montant. Pas de facture avant validation. |

Raison : celui qui reçoit ne doit pas engager seul l'argent de l'entreprise.

La **demande de régularisation** a un seul proforma (fournisseur et prix déjà connus : c'est la seule exception à la règle des 3 fournisseurs). Si elle est **validée**, le surplus passe en stock disponible et devient facturable. Si elle est **rejetée**, le retour redevient obligatoire.

### 7.3 Suivi du « à retourner »

Un produit à retourner appartient au fournisseur : il ne doit pas rester indéfiniment chez nous.

- Le bon de retour a une **date limite** = réception + **délai de retour accepté par le fournisseur** *(configurable par fournisseur)*, et une **date d'enlèvement** à convenir.
- À mi-délai : rappel au magasinier et au service achat. Délai dépassé : alerte au supérieur.
- Le retour est **clôturé seulement** quand le magasinier confirme l'enlèvement ; à ce moment, la quantité sort du compteur « à retourner ».

| Décision après le délai | Conséquence |
|---|---|
| Relancer (nouvelle date) | Nouveau délai, rappels et alertes remis à zéro |
| Renvoyer à nos frais | Nouvelle date, transport à notre charge |
| Garder le surplus | Demande de régularisation (voir 7.2) |
| Mettre au rebut | Commentaire obligatoire : accord écrit du fournisseur |

### 7.4 Le reliquat

**Exemple :** commandé 100, accepté 70 → reliquat = **30**. La partie reçue est facturée et enregistrée (traçabilité), mais la commande complète n'est pas payée tant qu'il reste des réceptions à venir.

La **date promise** pour le reste est celle de l'offre du fournisseur. Rappel à mi-délai pour le service achat, alerte au supérieur si la date est dépassée.

| Décision | Conséquence |
|---|---|
| **Relancer** | Nouvelle date ; nombre de relances limité *(configurable, 2 par défaut)* |
| **Annuler le reste** | Ligne clôturée, « en route » diminue, budget libéré (30 × 10 000 = 300 000 Ar) |
| **Commander ailleurs** | On annule d'abord le reste chez le premier fournisseur, puis nouvelle demande d'achat complète |

Quand le maximum de relances est atteint, « relancer » est refusé : il faut annuler ou commander ailleurs.

### 7.5 Plusieurs produits, réception partielle

Commande de 2 produits, un seul reçu : on ne paie pas la commande complète, mais on **enregistre la facture** de ce qui est reçu. Le suivi se fait **ligne par ligne**.

```
FONCTION valider_reception(br)     // tout dans une seule transaction
POUR CHAQUE ligne du BR :
    max_accepte ← commandé (surplus non autorisé) ou commandé × (1 + tolérance ÷ 100)
    SI accepté_cumulé + accepté > max_accepte ALORS refuser (l'excédent doit être mis en « refusé surplus »)
    reliquat_avant ← max(0, commandé − accepté_cumulé)
    reliquat_après ← max(0, commandé − (accepté_cumulé + accepté))
    part_en_route ← reliquat_avant − reliquat_après
    part_surplus ← accepté − part_en_route
    EN_ROUTE → DISPONIBLE : part_en_route
    extérieur → DISPONIBLE : part_surplus
    extérieur → QUARANTAINE : quantité en quarantaine (+ création du lot)
    extérieur → À_RETOURNER : refusé qualité + refusé surplus (+ bons de retour proposés)
    SI reliquat_après = 0 ALORS ligne du BC clôturée
FIN
```

---

## 8. Quarantaine

> **Quarantaine** : produit présent physiquement, mais non utilisable, en attente de décision.

**Exemple :** 5 t de sucre blanc commandées. 4 t acceptées, 1 t un peu marron en quarantaine. Le fournisseur promet 1 t de sucre blanc sous 1 semaine.

| | Disponible | Quarantaine | En route |
|---|---|---|---|
| Après réception | 4 t | 1 t | 1 t |
| Si on décide de l'utiliser | 5 t | 0 t | 0 t |

La tonne en quarantaine reste **« en route »** : elle est encore due par le fournisseur tant qu'elle n'est pas acceptée.

**Durée maximale** *(configurable par produit)* : une quarantaine n'est jamais illimitée. Pour un produit périssable, la limite ne dépasse jamais la **date de péremption**. À mi-durée : rappel au magasinier ; durée dépassée : alerte au supérieur.

**Trois sorties possibles**, décidées par une personne :

| Décision | Effet |
|---|---|
| **Remettre en stock** | La quantité devient **acceptée** (donc facturable) ; le contrôle de tolérance du 7.1 s'applique ; « en route » diminue de la part qui comble le reliquat |
| **Retourner** | Va dans « à retourner » ; un bon de retour est créé (motif qualité) |
| **Mettre au rebut** (jeter) | Sort du système ; commentaire obligatoire ; la perte (quantité × prix) est enregistrée |

---

## 9. Stock : compteurs, mouvements et réservation

**Définition simple :** chaque produit a cinq compteurs (un seul entrepôt) :

| Compteur | Signification |
|---|---|
| **Disponible** | Utilisable (une partie peut être réservée) |
| **Réservé** | Partie du disponible déjà promise ; ne peut jamais dépasser le disponible |
| **En route** | Commandé, pas encore accepté |
| **Quarantaine** | En attente de décision |
| **À retourner** | Appartient au fournisseur, en attente d'enlèvement |

**Règle de base :** le stock bouge à la **réception** (BR), pas au bon de commande. Le BC crée seulement du « en route ».

**Règle de « en route » d'une ligne :** `max(0, commandé − cumul accepté)`. Seule la part **acceptée** qui comble un reste à livrer le diminue ; ce qui est en quarantaine ou refusé pour qualité reste « en route », car le fournisseur le doit toujours.

**Exemple :** on commande 100 sacs ; BR : 95 acceptés, 3 refusés (abîmés), 2 non livrés.

| Événement | Disponible | En route | À retourner |
|---|---|---|---|
| Départ | 0 | 0 | 0 |
| BC de 100 sacs | 0 | 100 | 0 |
| BR validé | 95 | 5 | 3 |

**Journal des mouvements :** chaque changement est une ligne « tant de quantité est passée du compteur X au compteur Y, à cause du document Z, par telle personne ». Un compteur ne se modifie jamais directement : tout passe par une fonction unique, **dans une transaction** (soit tout est enregistré, soit rien). Un compteur ne peut pas devenir négatif.

```
FONCTION deplacer(produit, source, cible, quantité, document, utilisateur)
1. ouvrir une transaction
2. SI source existe : retirer la quantité (erreur si le stock est insuffisant)
3. SI cible existe : ajouter la quantité
4. écrire une ligne dans le journal
5. valider la transaction
FIN
```

### Réservation (production)

La production **réserve** du stock pour un besoin ; le réservé est une partie du disponible mise de côté.

| Action | Effet |
|---|---|
| **Réserver** | Refusé si disponible − réservé < quantité demandée ; sinon réservé augmente |
| **Libérer** | Le réservé diminue, le disponible ne change pas |
| **Consommer** | La production utilise le produit : réservé et disponible diminuent |

**Exemple :** disponible 30, réservé 5. On réserve 10 → réservé 15. On consomme 10 → disponible 20, réservé 5.

---

## 10. Facture, rapprochement et paiement

> **Rapprochement à trois** : vérifier que la facture est cohérente avec la commande (prix) et avec la réception (quantité acceptée).
> **Échéance** : date de la facture + délai de paiement du BC.

### 10.1 Quantité facturable

Elle vaut : **acceptée au BR** + **quarantaine remise en stock** + **surplus conservé et confirmé**. Une quantité déjà facturée par une autre facture n'est plus facturable.

### 10.2 Rapprochement d'une facture

```
FONCTION rapprocher_facture(facture)
POUR CHAQUE ligne :
    SI le produit n'est pas dans la commande ALORS erreur
    SI prix facture ≠ prix du BC ALORS erreur
    SI quantité facturée > facturable − déjà facturé ailleurs ALORS erreur
SI erreurs ALORS statut BLOQUEE + motif + alerte au service achat
SINON statut VALIDEE
FIN
```

Une facture bloquée n'est pas corrigée en silence : le service achat contacte le fournisseur, l'ancienne facture est **annulée** et la corrigée refait le même rapprochement. Si le produit ne correspond pas du tout, la réception est bloquée et un bon de retour est créé.

**Exemple (sucre) :** accepté 12 t à 1 005 000 Ar.

| Entrée | Résultat |
|---|---|
| Facture de 20 t | **Bloquée** (20 > 12 acceptées) |
| Facture corrigée de 12 t | **Validée** : 12 060 000 Ar |
| Paiement de 6 000 000 Ar | Partiellement payée (reste 6 060 000) |
| Paiement de 6 060 000 Ar | **Payée** |
| Paiement de 7 000 000 Ar | **Refusé** (dépasse le reste) |

### 10.3 Règles de paiement

- Seule la **Finance** paie, et seulement une facture **validée**.
- Un paiement ne dépasse jamais le **reste à payer**.
- Tant qu'il reste des **lignes de commande ouvertes** (réceptions à venir), on ne paie pas, sauf si le paramètre `PAIEMENT_PARTIEL_AUTORISE` est à 1 *(configurable, 0 par défaut)*.
- La même facture d'un fournisseur ne s'enregistre **qu'une fois** (même numéro).
- Quand toutes les lignes sont terminées et toutes les factures payées ou annulées, le **BC et la demande sont clôturés**.
- Le **montant total** d'une facture n'est pas stocké : il est toujours calculé à partir de ses lignes.

---

## 11. Réclamation après paiement

Produits reçus et payés, mais certains sont défectueux :
1. Clic sur l'**ID de la commande**.
2. Clic sur l'**ID de la ligne de commande**.
3. Popup de réclamation : choix du **type** (détérioration, mauvaise qualité, autre) et **commentaire**.

Le dossier garde aussi une **quantité concernée** et un **statut** (ouverte, en cours, résolue, rejetée) pour suivre la résolution.

**Exemple :** commande n° 125, ligne 2 (50 sacs), 8 sacs déchirés → « Détérioration : 8 sacs déchirés à l'ouverture ».

---

## 12. Les contrôles à faire

| Moment | Contrôle | Si problème |
|---|---|---|
| Avant la demande | Stock utilisable suffisant ? | Pas de demande |
| Avant le BC | Demande validée par toute la chaîne ? | Pas de BC |
| À la réception | Quantités réparties, tolérance de surplus respectée ? | Refus du BR, retour |
| À la saisie de la facture | Rapprochement à trois | Facture bloquée |
| Avant paiement | Facture validée, reste à payer suffisant, réceptions terminées ? | Pas de paiement |
| Après paiement | Produit défectueux ? | Réclamation |

---

## 13. Paramètres configurables (récapitulatif)

| Paramètre | Valeur de départ | Où |
|---|---|---|
| Seuil « direction du demandeur valide » | 1 000 000 Ar | table `parametre` |
| Seuil « DG valide » | 10 000 000 Ar | table `parametre` |
| Délai de réponse d'un validateur | 24 h (urgent) / 120 h (normal) | table `parametre` |
| Écart de prix maximal en % | 1 % | `parametre`, ou par catégorie |
| Écart de prix maximal en montant | 500 000 Ar | `parametre`, ou par catégorie |
| Paiement avant fin des réceptions | 0 (interdit) | table `parametre` |
| Relances maximales d'un reliquat | 2 | table `parametre` |
| Surplus autorisé et tolérance | par produit | table `produit` |
| Durée maximale de quarantaine | par produit | table `produit` |
| Délai de retour accepté | par fournisseur | table `fournisseur` |
| Droits des départements sur les catégories | par département | table `categorie_departement` |
| Rappel | à la moitié du délai | règle fixe |

---

## 14. Glossaire

| Mot | Définition simple |
|---|---|
| **Proforma** | Aperçu de la future facture, avant la commande |
| **BC** | Bon de commande : « je commande » |
| **BL** | Bon de livraison : ce que le fournisseur annonce avoir livré |
| **BR** | Bon de réception : ce que nous avons compté et accepté |
| **Facture** | Demande de paiement du fournisseur |
| **Reliquat** | Ce qui est commandé mais pas encore accepté |
| **Bon de retour** | Document pour renvoyer un produit refusé |
| **Surplus** | Quantité reçue en plus de la commande |
| **Tolérance** | Pourcentage de surplus accepté sans nouvelle validation |
| **Quarantaine** | Stock en attente de décision, non utilisable |
| **Rebut** | Produit jeté ou détruit |
| **Dérogation** | Choix qui s'écarte de la règle (fournisseur pas le moins cher) |
| **Escalade** | Transmission d'une décision au supérieur quand le délai est dépassé |
| **Rapprochement à trois** | Comparer commande, réception et facture avant de payer |
| **Échéance** | Date limite de paiement d'une facture |
| **Réservé** | Stock présent mais promis à la production |
| **En route** | Commandé, pas encore accepté |
| **Stock utilisable** | Disponible − réservé + en route |
| **Mouvement de stock** | Ligne du journal : une quantité passe d'un compteur à un autre |
| **Transaction** | Bloc d'opérations en base : tout réussit ou tout est annulé |
| **Traçabilité** | Historique complet : quoi, quand, par qui |
| **Workflow** | Suite d'étapes à valider dans un ordre précis |
| **Cron** | Planificateur du serveur qui lance une commande à heure fixe |

---

## 15. Hors périmètre et points ouverts

**Hors périmètre pour le moment :**
- **Les ventes** : documentées plus tard, dans un document séparé. La seule sortie de stock actuelle est la consommation par la production ; le compteur « réservé » sera alimenté plus tard aussi par les commandes clients.
- **Plusieurs entrepôts** : un seul pour l'instant.
- **Jours ouvrés et jours fériés** : les délais comptent en heures réelles.
- **Écrans et routes** (Vue.js ↔ CodeIgniter) : prochaine étape.

**Points ouverts (à décider) :**
1. **Séparation des tâches** : celui qui a validé une demande peut-il aussi payer la facture ? Courant en entreprise de l'interdire, non prévu dans la note d'origine.
2. **Seuils de montant** : les valeurs 1 000 000 et 10 000 000 Ar sont des exemples à confirmer.
3. **Champs de réclamation** (statut, quantité concernée) : ajoutés au-delà de la note, à garder ou retirer.
4. **Plusieurs rôles par utilisateur** : un seul pour l'instant ; à revoir si un cas réel l'exige.

---

## 16. Correspondance avec la base de données

| Partie du document | Tables principales |
|---|---|
| 1. Organisation | `roles`, `departement`, `utilisateur` |
| 2 et 13. Paramètres | `parametre`, `categorie_produit`, `categorie_departement`, `produit`, `fournisseur` |
| 3 et 5. Demande, proformas | `demande_achat`, `demande_achat_ligne`, `proforma`, `proforma_ligne`, `etape_validation` |
| 4. Notifications et suivi | `notification`, `audit_log`, `execution_tache` |
| 6 et 7. Commande, réception, retour | `bon_commande`, `bon_commande_ligne`, `bon_livraison`, `bon_reception`, `bon_retour`, `surplus_conserve` |
| 8. Quarantaine | `lot_quarantaine` |
| 9. Stock | `stock`, `mouvement_stock`, `reservation` |
| 10. Facture, paiement | `facture`, `facture_ligne`, `paiement` |
| 11. Réclamation | `reclamation` |
| Numérotation | `sequence_reference` |
