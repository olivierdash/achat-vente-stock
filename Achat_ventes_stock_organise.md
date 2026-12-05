# Processus Achat, Réception et Stock

> Version réorganisée et expliquée simplement de la prise de note.
> Chaque partie suit le même schéma : **Définition → Exemple chiffré → Utilité dans le projet**.

---

## 0. Vue d'ensemble

```mermaid
flowchart TD
    A[Besoin d'un produit] --> B{Stock suffisant ?}
    B -- Oui --> Z[Pas de demande d'achat]
    B -- Non --> C[Demande d'achat]
    C --> D[Validation selon le montant]
    D --> E[Saisie de 3 proformas minimum]
    E --> F[Le système propose le meilleur fournisseur]
    F --> G[Choix final / Direction générale]
    G --> H{Finance : assez d'argent ?}
    H -- Non --> X[Blocage / attente]
    H -- Oui --> I[Validation des 4 directions]
    I --> J[Bon de commande - BC]
    J --> K[Réception - BR]
    K --> L{Contrôle qualité}
    L -- Défaut --> M[Bon de retour / Quarantaine]
    L -- OK --> N[Entrée en stock]
    N --> O[Facture]
    O --> P[Paiement]
    P --> Q[Réclamation possible après paiement]
```

**En une phrase :** on n'achète que si le stock est vide, on compare au moins 3 fournisseurs, on fait valider, on commande, on contrôle ce qu'on reçoit, puis on paie seulement ce qui est bon.

---

## 1. Vérifier le stock avant d'acheter

**Définition simple :** avant toute demande d'achat, le directeur achat regarde si le produit existe déjà en stock.

**Exemple :** on a besoin de 100 sacs de farine. Le stock en contient 120 → **pas de demande d'achat**. S'il en contient 30 → on achète seulement les 70 manquants (à confirmer, voir section 13).

**Utilité dans le projet :** éviter d'acheter pour rien et de bloquer de l'argent. Le système doit afficher le stock au moment de la demande.

---

## 2. Qui peut faire une demande d'achat ?

**Définition simple :** chaque département n'achète que ce qui concerne son métier.

**Exemple :**
- Le département **Achat** et le département **Production** peuvent demander des matières premières (sucre, farine…).
- Le département **Informatique** ne demande **pas** de matières premières, mais du matériel informatique.

**Utilité dans le projet :** il faut des **droits par département** : chaque département ne voit et ne demande que sa catégorie de produits.

**Validation selon le montant :** plus le montant est élevé, plus le niveau de validation est haut.

| Montant (exemple à définir) | Validateur |
|---|---|
| Jusqu'à 1 000 000 Ar | Chef de service |
| 1 000 001 à 10 000 000 Ar | Direction |
| Plus de 10 000 000 Ar | Direction générale |

> Les seuils ci-dessus sont **des exemples** : la note ne les précise pas.

---

## 3. Comparer les fournisseurs (minimum 3)

**Définition simple :** si le produit n'est pas en stock, le service achat demande une offre à **au moins 3 fournisseurs**.

> **Proforma** : un aperçu de la future facture, envoyé par le fournisseur avant la commande. Ce n'est pas une vraie facture.

On saisit les proformas dans le système, qui compare et propose le meilleur choix.

**Les 3 critères d'une offre** (définis par la **Finance**) :
1. **Prix**
2. **Délai de livraison** (en combien de jours on reçoit)
3. **Délai de paiement** (en combien de jours on doit payer après réception)

**Règle de départage (dans cet ordre) :**
1. Le moins cher gagne.
2. Si les prix sont égaux → celui qui livre le plus vite.
3. Si prix et livraison sont égaux → celui qui accepte le paiement le plus tard (plus de temps pour payer = mieux).

**Exemple chiffré :**

| Fournisseur | Prix unitaire | Livraison | Paiement |
|---|---|---|---|
| A | 1 000 Ar | 5 jours | 30 jours |
| B | 950 Ar | 7 jours | 15 jours |
| C | 950 Ar | 3 jours | 30 jours |

- Prix le plus bas : B et C (950 Ar) → égalité.
- On regarde la livraison : C (3 jours) bat B (7 jours).
- **Le système propose C.**

**Utilité dans le projet :** c'est la fonction « choix automatique du fournisseur ». Elle évite les choix à l'intuition et laisse une trace.

---

## 4. Aider la direction à décider

**Définition simple :** le système ne décide pas seul. Il montre à la direction les **différences** entre les 3 fournisseurs (prix, livraison, paiement) avec leurs avantages et inconvénients.

- Le **service achat** définit la **priorité du demandeur** (urgent, normal…).
- Selon la priorité, la **Direction générale** intervient. **Elle a le dernier mot.**

**Pourquoi une petite différence peut compter (exemple de la note) :**
- Différence de **2 Ar** par unité.
- Pour 10 unités : 2 × 10 = **20 Ar**, négligeable.
- Pour 1 000 000 000 d'unités : 2 × 1 000 000 000 = **2 000 000 000 Ar (2 milliards)**, énorme.

→ Le système doit donc afficher la différence **en pourcentage ET en montant total**, pas seulement par unité.

**Cas où la différence de prix est très faible (par exemple moins de 1 %) :** le prix ne départage plus vraiment. On passe alors à une **priorité entre les 3 critères** (prix, délai de livraison, délai de paiement).

**Exemple :** A = 1 000 Ar, C = 995 Ar → écart de 0,5 % < 1 %. Le prix compte peu, on regarde plutôt la livraison et le paiement.

---

## 5. Validations avant le bon de commande

**Définition simple :** une fois le fournisseur choisi, plusieurs validations sont obligatoires avant d'émettre le **BC (bon de commande)**.

> **Bon de commande (BC)** : document officiel qui dit au fournisseur « nous commandons tel produit, en telle quantité, à tel prix ».

**Ordre à respecter :**
1. **Direction financière** : vérifie qu'il y a assez d'argent.
2. Choix validé par :
   - la direction **demandeur**
   - la direction **acheteur**
   - la direction **fournisseur** (validation du choix du fournisseur)
   - la **direction générale**
3. Émission du **BC**.

**Utilité dans le projet :** c'est un **workflow de validation** (une chaîne d'approbations). Le BC ne peut pas sortir tant qu'une étape n'est pas validée.

---

## 6. Les documents, du BC au paiement

| Étape | Document | Explication simple | Qui le crée |
|---|---|---|---|
| 1 | **BC** (bon de commande) | « Je commande » | Nous |
| 2 | **BR** (bon de réception) | « J'ai bien reçu » | Nous, à l'arrivée |
| 3 | **Bon de livraison** | Ce que le fournisseur dit avoir livré | Saisi manuellement selon ce qui est reçu |
| 4 | **Facture** | « Vous me devez cette somme » | Fournisseur |
| 5 | **Paiement** | On paie | Finance |

**Règle :** on organise le paiement **quand on a la facture**, pas avant.

**Exemple :** commande de 100 sacs à 10 000 Ar → BC = 1 000 000 Ar. Réception de 100 sacs → BR. Facture de 1 000 000 Ar → paiement.

---

## 7. Réception partielle, surplus et reliquat

> **Reliquat / reste à livrer** : la quantité commandée qui n'a pas encore été livrée.
> **Bon de retour** : document pour renvoyer au fournisseur ce qui est refusé.
> **Surplus de réception** : on reçoit **plus** que ce qu'on avait commandé.

### 7.1 Livraison incomplète (moins que prévu)

**Exemple :** on commande 10, on en reçoit 7 → **reste à livrer = 3**.

### 7.2 Livraison avec retour

**Exemple :** on commande 10, on rend 3 (défectueux) → **reliquat = 3** (le fournisseur doit nous les renvoyer).

### 7.3 Surplus (plus que prévu)

**Exemple :** on commande 10, on reçoit 20, **15 sont acceptés** :
- Ce n'est **pas** un reliquat, c'est un **surplus de livraison**.
- On **paie une facture de 15** (ce qui est accepté).
- Les 5 restants sont refusés (bon de retour).

**Règle importante :** pour **chaque produit**, on définit s'il **accepte** ou non le surplus.

| Produit | Surplus accepté ? |
|---|---|
| Sucre | Oui |
| Médicament | Non |

### 7.4 Commande de plusieurs produits, réception partielle

**Exemple :** on commande 2 produits différents, on n'en reçoit qu'**un seul** (la moitié).
- On **ne peut pas encore payer** la commande complète.
- On **enregistre quand même la facture** de ce qui a été reçu, pour garder la **traçabilité**.

> **Traçabilité** : pouvoir retrouver l'historique de chaque produit (quand reçu, combien, quelle facture).

**Utilité dans le projet :** une commande peut avoir plusieurs réceptions et plusieurs factures. Il faut donc gérer, **ligne par ligne**, la quantité commandée / reçue / acceptée / restante.

---

## 8. Contrôle qualité et quarantaine

**Définition simple :** à la réception, on vérifie la qualité. Un produit douteux n'est ni accepté ni refusé tout de suite : il est mis en **quarantaine**.

> **Quarantaine** : zone de stock « en attente » où le produit existe physiquement mais n'est pas disponible pour la production ou la vente.

**Exemple chiffré :**
- On commande **5 tonnes de sucre blanc**.
- **4 tonnes** sont blanches → acceptées, stock disponible **+4 t**.
- **1 tonne** est un peu marron → **quarantaine** (+1 t en quarantaine).
- Le fournisseur promet de livrer **1 tonne de sucre blanc dans 1 semaine**.
- En cas d'imprévu (besoin urgent), on peut **décider de l'utiliser** : la tonne passe de la quarantaine au **stock disponible**.

| | Disponible | Quarantaine |
|---|---|---|
| Avant | 0 t | 0 t |
| Après réception | 4 t | 1 t |
| Si on décide de l'utiliser | 5 t | 0 t |

**Utilité dans le projet :** le stock a au moins **2 statuts** : *disponible* et *quarantaine*, avec un bouton pour passer de l'un à l'autre.

---

## 9. Réclamation après paiement

**Définition simple :** on a reçu les produits et payé la facture, puis on découvre que certains sont défectueux. L'entreprise peut faire une **réclamation**.

**Comment ça marche dans l'application :**
1. L'utilisateur clique sur l'**ID de la commande**.
2. Puis sur l'**ID de la ligne de commande** concernée.
3. Une **popup de réclamation** s'ouvre.
4. Il choisit le **type** :
   - Détérioration
   - Mauvaise qualité
   - Autre
5. Il écrit un **commentaire**.

**Exemple :** commande n° 125, ligne 2 (50 sacs), 8 sacs déchirés → type « Détérioration », commentaire « 8 sacs déchirés à l'ouverture ».

**Utilité dans le projet :** garder une trace du problème et pouvoir discuter avec le fournisseur (remboursement, remplacement…).

---

## 10. Quand le stock change-t-il ?

**Règle de la note :** le stock bouge à partir de la **réception**, **pas** à partir du bon de commande.

**Exemple :** on commande 100 sacs le 1er du mois. Le stock reste à 0. Le 5, on reçoit 100 sacs, **seulement là** le stock passe à 100.

**Pourquoi :** une commande est une promesse, pas un produit réel. Tant qu'on n'a rien reçu, il n'y a rien à stocker.

> ⚠️ La note dit « le stock de l'*envoyeur* diminue ». À clarifier : cela veut dire que **le stock du fournisseur diminue** quand il livre, et que **le nôtre augmente** à la réception.

---

## 11. Les contrôles à faire (validations)

| Moment | Contrôle | Si problème |
|---|---|---|
| Après le BC | Les produits commandés sont-ils bien arrivés ? | Gérer le reste à livrer |
| À la réception de la facture | La facture correspond-elle à la commande (produit, quantité, prix) ? | **Bloquer la réception** et faire un **bon de retour** |
| Avant paiement | Commande, réception et facture sont-elles cohérentes ? | Ne pas payer |
| Après paiement | Un produit est-il défectueux ? | Faire une **réclamation** |

**Exemple :** BC = 100 sacs à 10 000 Ar. Réception = 100 sacs. Facture = 120 sacs → incohérence → **blocage**, on ne paie pas avant correction.

> Ce contrôle à trois (commande + réception + facture) s'appelle en comptabilité le « **rapprochement à trois** ».

---

## 12. Glossaire

| Mot | Définition simple |
|---|---|
| **Proforma** | Aperçu de la future facture, avant la commande |
| **BC** | Bon de commande : « je commande » |
| **BR** | Bon de réception : « j'ai reçu » |
| **Bon de livraison** | Document qui décrit ce qui a été livré |
| **Facture** | Demande de paiement du fournisseur |
| **Reliquat / reste à livrer** | Ce qui a été commandé mais pas encore reçu |
| **Bon de retour** | Document pour renvoyer un produit refusé |
| **Surplus** | Quantité reçue en plus de la commande |
| **Quarantaine** | Stock en attente de décision, non disponible |
| **Traçabilité** | Historique complet : on peut retrouver qui, quoi, quand |
| **Workflow** | Suite d'étapes à valider dans un ordre précis |
| **Réclamation** | Plainte officielle au fournisseur sur un produit reçu |

---

## 13. Points à clarifier (pour compléter la conception)

1. **Quantité à acheter** : si le stock est partiel (30 sur 100), achète-t-on 70, ou rien tant que le stock n'est pas à zéro ? La note dit « s'il y en a encore, on ne fait pas la demande ».
2. **Seuils de validation par montant** : quels montants, quels validateurs ?
3. **Seuil de différence de prix** : est-ce bien 1 % ? Peut-il changer selon le produit ?
4. **Ordre BR / bon de livraison** : la note dit « BR puis bon de livraison saisi manuellement ». Est-ce que le bon de livraison vient du fournisseur et le BR est notre propre saisie ?
5. **Surplus** : que fait-on du surplus non accepté ? (retour automatique au fournisseur ?)
6. **Reliquat** : le fournisseur a-t-il un délai pour livrer le reste ? Que se passe-t-il s'il ne le fait pas ?
7. **Titre « ventes »** : le fichier s'appelle *Achat_ventes_stock* mais la note ne parle que des achats et du stock. Les ventes sont-elles à documenter à part ?
8. **Stock de l'envoyeur** : préciser (voir section 10).
