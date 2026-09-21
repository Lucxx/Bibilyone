# Bibilyone 📚

Bibilyone est une application web dynamique de gestion et de partage de livres (type bibliothèque numérique ou light novels/romans). Elle permet aux utilisateurs de s'inscrire, de se connecter, de rechercher des livres, d'en publier de nouveaux, de consulter les détails des ouvrages et de gérer leur profil.

---

## 🛠️ Technologies Utilisées

* **Langage :** PHP
* **Base de données :** MySQL
* **Serveur Local (développement) :** Laragon (Apache, MySQL, PHP)
* **Mise en page / Style :** HTML5, CSS3 (avec des éléments modernes d'interface utilisateur)

---

## 📂 Structure du Projet

L'arborescence du projet s'articule autour des fichiers suivants :

```text
bibilione-main/
├── .htaccess                 # Configuration pour la réécriture d'URL (Apache)
├── .user.ini                 # Configuration personnalisée de PHP
├── assets/                   # Ressources statiques
│   └── covers/               # Images de couverture des livres (WebP)
├── config/
│   └── db.php                # Connexion à la base de données MySQL
├── includes/
│   ├── header.php            # En-tête commun du site
│   └── footer.php            # Pied de page commun du site
├── sql/
│   └── database.sql          # Script SQL de création de la base de données
├── index.php                 # Page d'accueil du site
├── login.php                 # Page de connexion utilisateur
├── logout.php                # Script de déconnexion
├── register.php              # Page d'inscription utilisateur
├── dashboard.php             # Tableau de bord utilisateur
├── profile.php               # Gestion du profil
├── publish.php               # Formulaire de publication d'un livre
├── edit_book.php             # Modification d'un livre existant
├── book_details.php          # Affichage des détails d'un livre
├── contact.php               # Page de contact
└── search.php                # Fonctionnalité de recherche
```

---

## 🚀 Installation et Lancement (En Local avec Laragon)

Pour faire tourner ce projet sur votre machine locale :

1. **Prérequis :** Téléchargez et installez [Laragon](https://laragon.org/).
2. **Clonage / Copie :** Placez le dossier du projet `bibilyone-main` (ou renommez-le `bibily`) à l'intérieur du répertoire racine de Laragon : 
   `laragon/www/bibily/`
3. **Démarrage :** Lancez Laragon et cliquez sur **Start All** (Apache et MySQL doivent être actifs).
4. **Base de données :**
   * Ouvrez phpMyAdmin (bouton *Database* dans Laragon).
   * Créez une base de données (par exemple nommée `bibily`).
   * Importez le fichier fourni dans `sql/database.sql`.
5. **Configuration :** Vérifiez que les identifiants de connexion dans `config/db.php` correspondent à votre configuration locale (par défaut sous Laragon : utilisateur `root`, mot de passe vide).
6. **Accès :** Ouvrez votre navigateur et rendez-vous sur :
   `http://localhost/bibily/`

---

## 🌐 Passage en Production (Hébergement)

Pour mettre le projet en ligne sur un hébergeur (gratuit ou payant) :
1. Compressez l'ensemble des fichiers du projet au format `.zip`.
2. Importez et décompressez ce `.zip` dans le dossier racine de votre hébergement (ex: `public_html` ou `www`).
3. Exportez votre base de données locale depuis phpMyAdmin et réimportez-la dans le phpMyAdmin de votre hébergeur.
4. Mettez à jour les paramètres de connexion à la base de données dans le fichier `config/db.php` avec les identifiants fournis par votre hébergeur (le serveur ne sera plus nécessairement `localhost`).

---

## 👤 Auteur / Concepteur
Projet développé dans le cadre d'un apprentissage du développement web dynamique (PHP/MySQL).