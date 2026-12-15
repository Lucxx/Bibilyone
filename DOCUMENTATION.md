# Bibilyone — Documentation du projet

> Application web de gestion d'une bibliothèque : catalogue en ligne, réservation d'ouvrages, avis des lecteurs et back-office pour les bibliothécaires.

| | |
|---|---|
| **Type de projet** | Projet pédagogique en équipe (BTS SIO, option SLAM) |
| **Période** | 29/10/2025 → 28/02/2026 |
| **Technologies** | PHP 8 (PDO), MySQL, HTML5, Tailwind CSS, JavaScript |
| **Environnement** | Laragon (Apache + MySQL + PHP) en local, hébergement mutualisé en production |
| **Gestion de versions** | GitLab (dépôt d'équipe), GitHub (copie personnelle) |
| **Compétences BTS mobilisées** | Développer la présence en ligne de l'organisation · Travailler en mode projet · Mettre à disposition des utilisateurs un service informatique |

---

## 1. Contexte et besoin

Une bibliothèque souhaite moderniser sa relation avec ses lecteurs. Aujourd'hui, pour savoir si un livre est disponible, il faut se déplacer ou téléphoner. Les bibliothécaires gèrent les prêts sur papier et n'ont pas de vue d'ensemble des stocks.

**Objectif :** proposer un site web qui permette :

- aux **lecteurs** de consulter le catalogue, de réserver un livre disponible et de donner leur avis ;
- aux **bibliothécaires** de publier et modifier les ouvrages, de gérer les stocks et de valider les réservations ;
- à l'**administrateur** de superviser les comptes utilisateurs et les messages reçus.

## 2. Acteurs et rôles

L'application distingue quatre profils. Le rôle est stocké dans la table `users` (colonne `role`) et vérifié côté serveur sur chaque page protégée.

| Acteur | Rôle en base | Droits |
|---|---|---|
| Visiteur | (non connecté) | Consulter et rechercher dans le catalogue, voir le détail d'un livre, envoyer un message de contact, créer un compte |
| Membre | `member` (par défaut) | + réserver un livre, noter (1 à 5 étoiles) et commenter, gérer sa liste de souhaits, consulter son profil, ses réservations et son historique de lecture |
| Bibliothécaire | `librarian` | + publier et modifier des livres, gérer le stock, valider, annuler et clôturer des réservations (tableau de bord) |
| Administrateur | `admin` | + voir et supprimer des utilisateurs, lire les messages de contact |

## 3. Fonctionnalités

### 3.1 Côté lecteur

| Fonctionnalité | Page | Description |
|---|---|---|
| Catalogue | `index.php` | Grille de cartes (couverture, titre, auteur, genre, année), du plus récent au plus ancien |
| Recherche | `index.php?search=…` | Recherche par titre, auteur ou genre, accessible depuis la barre de navigation |
| Fiche d'un livre | `book_details.php?id=…` | Description, note moyenne, nombre d'avis, disponibilité en stock, commentaires |
| Réservation | `book_details.php` | Crée une demande `pending` si le livre est en stock et que l'utilisateur n'a pas déjà une réservation active |
| Avis | `book_details.php` | Note de 1 à 5 (une seule note par lecteur et par livre, modifiable) et commentaire libre |
| Liste de souhaits | `book_details.php` | Ajout ou retrait d'un livre en favori |
| Profil | `profile.php` | Informations du compte, réservations avec leur statut, liste de souhaits, historique des livres rendus, derniers commentaires |
| Inscription / connexion | `register.php`, `login.php` | Connexion par nom d'utilisateur **ou** email |
| Contact | `contact.php` | Formulaire enregistré en base ; pré-rempli si l'utilisateur est connecté |
| Thème clair / sombre | `includes/header.php` | Choix mémorisé dans le navigateur (`localStorage`), sinon préférence du système |

### 3.2 Côté bibliothécaire et administrateur

| Fonctionnalité | Page | Description |
|---|---|---|
| Publier un livre | `publish.php` | Formulaire avec envoi d'une image de couverture (JPG, PNG ou WebP, 5 Mo max) |
| Modifier un livre | `edit_book.php` | Mise à jour des informations ; l'ancienne couverture est supprimée du serveur si elle est remplacée |
| Tableau de bord | `dashboard.php` | Réservations en attente, prêts en cours, stock de chaque livre |
| Gestion des utilisateurs | `dashboard.php` | (admin) Liste des comptes avec leur rôle et suppression d'un compte (sauf le sien) |
| Messages de contact | `dashboard.php` | (admin) Lecture des messages reçus |

### 3.3 Cycle de vie d'une réservation

C'est la règle de gestion centrale du projet : le stock n'est décrémenté qu'au moment où le bibliothécaire valide le prêt.

```mermaid
stateDiagram-v2
    [*] --> pending : Le membre réserve (stock > 0)
    pending --> validated : Le bibliothécaire valide (stock - 1)
    pending --> cancelled : Le bibliothécaire annule
    validated --> returned : Livre rendu (stock + 1)
    validated --> cancelled : Annulation (stock + 1)
    returned --> [*]
    cancelled --> [*]
```

Chaque changement d'état qui touche au stock est fait dans une **transaction SQL** avec un verrou `SELECT … FOR UPDATE` sur la ligne du livre. Deux bibliothécaires qui valident en même temps la dernière réservation d'un livre ne peuvent donc pas faire passer le stock en négatif.

## 4. Architecture technique

### 4.1 Organisation du code

L'application suit une architecture PHP « page par page » : chaque fichier traite sa requête (lecture des paramètres, contrôle des droits, requêtes SQL) puis affiche le HTML. Les éléments communs sont factorisés.

```text
Bibilyone/
├── config/db.php          Connexion PDO à MySQL (mode exception, fetch associatif)
├── includes/
│   ├── header.php         Session, navigation selon le rôle, thème, barre de recherche
│   └── footer.php         Pied de page commun
├── sql/database.sql       Script de création de la base + jeu de données de démonstration
├── assets/covers/         Couvertures envoyées par les bibliothécaires (WebP)
├── index.php              Catalogue et recherche
├── book_details.php       Fiche livre, réservation, avis, favoris
├── login.php / register.php / logout.php
├── profile.php            Espace personnel du membre
├── publish.php / edit_book.php
├── dashboard.php          Back-office bibliothécaire / admin
├── contact.php
├── download               Contenu du fichier .htaccess (réécriture d'URL)
└── user.ini               Configuration PHP de production (journalisation des erreurs)
```

### 4.2 Schéma de fonctionnement

```mermaid
flowchart LR
    U[Navigateur] -- HTTP --> A[Apache + .htaccess]
    A --> P[Pages PHP]
    P -- PDO / requêtes préparées --> DB[(MySQL)]
    P -- upload --> F[assets/covers/]
```

### 4.3 URLs propres

Le fichier `.htaccess` (versionné sous le nom `download`) active `mod_rewrite` pour masquer l'extension `.php` : l'adresse `/login` sert `login.php`, et `/Bibilyone` sert la page d'accueil. Les liens de navigation utilisent ces adresses courtes.

## 5. Base de données

### 5.1 Modèle de données

```mermaid
erDiagram
    USERS ||--o{ BOOKS : publie
    USERS ||--o{ RESERVATIONS : effectue
    BOOKS ||--o{ RESERVATIONS : concerne
    USERS ||--o{ RATINGS : donne
    BOOKS ||--o{ RATINGS : recoit
    USERS ||--o{ COMMENTS : ecrit
    BOOKS ||--o{ COMMENTS : recoit
    USERS ||--o{ FAVORITES : ajoute
    BOOKS ||--o{ FAVORITES : figure_dans
    USERS |o--o{ CONTACT_MESSAGES : envoie

    USERS {
        int id PK
        varchar username UK
        varchar email UK
        varchar password "hash bcrypt"
        enum role "member, librarian, admin"
        timestamp created_at
    }
    BOOKS {
        int id PK
        varchar title
        varchar author
        text description
        varchar cover_url
        varchar genre
        int published_year
        int stock
        int user_id FK
        timestamp created_at
    }
    RESERVATIONS {
        int id PK
        int user_id FK
        int book_id FK
        enum status "pending, validated, cancelled, returned"
        timestamp created_at
        timestamp updated_at
    }
    RATINGS {
        int id PK
        int user_id FK
        int book_id FK
        tinyint rating "1 à 5"
    }
    COMMENTS {
        int id PK
        int user_id FK
        int book_id FK
        text comment
    }
    FAVORITES {
        int id PK
        int user_id FK
        int book_id FK
        timestamp created_at
    }
    CONTACT_MESSAGES {
        int id PK
        int user_id FK "nullable"
        varchar name
        varchar email
        varchar subject
        text message
    }
```

### 5.2 Règles d'intégrité

| Règle | Mise en œuvre |
|---|---|
| Un nom d'utilisateur et un email sont uniques | Contraintes `UNIQUE` + vérification avant insertion |
| Un lecteur ne note un livre qu'une fois | Clé unique `(user_id, book_id)` sur `ratings` + `INSERT … ON DUPLICATE KEY UPDATE` |
| Une note est comprise entre 1 et 5 | Contrainte `CHECK` en base + contrôle en PHP |
| Supprimer un utilisateur supprime ses avis et réservations | `ON DELETE CASCADE` |
| Supprimer un utilisateur conserve les livres qu'il a publiés | `ON DELETE SET NULL` sur `books.user_id` |
| Un message de contact peut venir d'un visiteur anonyme | `contact_messages.user_id` nullable |

## 6. Sécurité

| Risque | Protection mise en place |
|---|---|
| Injection SQL | Toutes les requêtes avec paramètres passent par des **requêtes préparées PDO** |
| Vol des mots de passe | Mots de passe hachés avec `password_hash()` (bcrypt), vérifiés avec `password_verify()` |
| Faille XSS | Toutes les données affichées passent par `htmlspecialchars()` |
| Accès non autorisé | Contrôle de session et du rôle **en base** (pas seulement en session) au début de chaque page protégée |
| Envoi de fichiers malveillants | Liste blanche de types d'image, taille limitée à 5 Mo, fichier renommé avec un identifiant unique |
| Incohérence du stock | Transactions et verrou `FOR UPDATE` |
| Fuite d'informations | En production, `display_errors = Off` et erreurs écrites dans un journal (`user.ini`) |

## 7. Installation

### 7.1 En local (Laragon)

1. Installer [Laragon](https://laragon.org/) puis lancer **Start All** (Apache et MySQL).
2. Copier le projet dans `laragon/www/bibilyone/`.
3. Renommer le fichier `download` en `.htaccess`.
4. Dans phpMyAdmin, créer une base `bibilyone` et importer `sql/database.sql`.
5. Adapter `config/db.php` (en local sous Laragon : hôte `localhost`, utilisateur `root`, mot de passe vide).
6. Ouvrir `http://localhost/bibilyone/`.
7. Créer un compte, puis lui donner le rôle `librarian` ou `admin` dans phpMyAdmin pour accéder au back-office.

### 7.2 Mise en production

1. Envoyer les fichiers sur l'hébergement (FTP ou gestionnaire de fichiers), dans le dossier public (`www` ou `public_html`).
2. Exporter la base locale depuis phpMyAdmin et l'importer chez l'hébergeur.
3. Renseigner dans `config/db.php` les identifiants fournis par l'hébergeur.
4. Vérifier que `mod_rewrite` est actif et que le dossier `assets/covers/` est accessible en écriture.

## 8. Scénario de démonstration (oral)

1. **Visiteur** : parcourir le catalogue, rechercher « Orwell », ouvrir la fiche de *1984*.
2. **Inscription** puis connexion avec l'email.
3. **Membre** : noter le livre, laisser un commentaire, l'ajouter à la liste de souhaits, le réserver. Montrer le statut « en attente » dans le profil.
4. **Bibliothécaire** : ouvrir le tableau de bord, valider la réservation et montrer le stock qui baisse, puis enregistrer le retour.
5. **Membre** : montrer le livre dans l'historique de lecture.
6. **Bibliothécaire** : publier un nouveau livre avec sa couverture.
7. Basculer en **thème sombre**.

## 9. Bilan

### Ce que le projet m'a apporté

- Concevoir une base de données relationnelle à partir d'un besoin (MCD, clés étrangères, contraintes).
- Gérer des droits d'accès par rôle côté serveur.
- Utiliser les transactions SQL pour garder des données cohérentes.
- Appliquer les bonnes pratiques de sécurité web (requêtes préparées, hachage, échappement).
- Mettre un site en ligne sur un hébergement réel et travailler en équipe avec Git.

### Limites connues et évolutions possibles

- **Script SQL à mettre à jour** : `sql/database.sql` ne crée pas encore la table `favorites`, ni les colonnes `users.role`, `books.stock` et `reservations.updated_at`, qui ont été ajoutées directement sur la base de production.
- **Identifiants de base** : les sortir du code (fichier `.env` non versionné) plutôt que de les écrire dans `config/db.php`.
- **Protection CSRF** : ajouter un jeton aux formulaires sensibles (réservation, suppression d'utilisateur).
- **Session** : appeler `session_regenerate_id()` après la connexion.
- **Fichier mort** : `search.php` n'est plus utilisé (la recherche passe par `index.php`) et peut être supprimé.
- **Évolutions fonctionnelles** : pagination du catalogue, date de retour prévue et relances, notification par email à la validation d'une réservation.
