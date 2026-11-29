# RPG-Stories

RPG-Stories est une application web permettant de gérer ses histoires de **RPG**. Elle propose une interface moderne basée sur React pour le front-end et PHP pour le back-end.

## Fonctionnalités

- Authentification des utilisateurs
- Gestion des campagnes & sagas
- Gestions des histoires & personnages
- Interface responsive adaptée aux mobiles et ordinateurs
- API RESTful sécurisée

## Structure du projet

```bash
rpg-stories/
├── api/                   # Back-end PHP (API)
│   ├── controllers/
│   ├── core/
│   │   ├── functions/
│   │   ├── helpers/
│   ├── enums/
│   ├── models/
│   │   ├── dtos/
│   │   ├── entities/
│   ├── repositories/
│   ├── routes/
│   ├── services/
│   ├── .env
│   ├── .env.production
│   ├── .htaccess
│   ├── index.php
├── app/                   # Front-end React JS
│   ├── build/
│   ├── node_modules/
│   ├── public/
│   ├── scripts/
│   ├── src/
│   │   ├── api/
│   │   ├── assets/
│   │   │   ├── fonts/
│   │   │   ├── icons/
│   │   │   ├── images/
│   │   │   ├── styles/
│   │   ├── components/
│   │   │   ├── features/
│   │   │   ├── inputs/
│   │   │   ├── modals/
│   │   │   ├── shared/
│   │   ├── enums/
│   │   ├── pages/
│   │   ├── utils/
│   │   │   ├── context/
│   │   │   ├── helpers/
│   │   │   ├── hooks/
│   │   │   ├── providers/
│   │   ├── App.css
│   │   ├── App.jsx
│   │   ├── main.css
│   │   ├── main.jsx
│   ├── .env.development
│   ├── .env.production
│   ├── .prettierrc
│   ├── eslint.config.mjs
│   ├── index.html
│   ├── package-lock.json
│   ├── package.json
│   ├── vite.config.js
├── dist/                  # Dossier de déploiement
├── files/                 # Dossier des fichiers (images, logs...)
├── sql/                   # Scripts SQL (non déployés)
├── .gitattributes
├── .gitignore
├── deploy.ps1             # Script de déploiement
├── README.md
```

## Installation

Le projet a été initialisé avec Vite.

### Prérequis

- Node.js >= 18
- PHP >= 8.2
- MySQL/MariaDB
- Serveur web (Apache, Nginx...)

### 1. Installation du front-end

```
cd app
npm install
```

### 2. Initialisation des fichiers d'environnements :

Initialiser les fichiers d'environnements front-end (_.env.development_, _.env.production_) et back-end (_.env_, _.env.production_) avec la commande suivante :

```
npm run init:env
```

### 3. Base de données

Importer ou créer la base `rpg_stories_db` :

```sql
CREATE DATABASE rpg_stories_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Créer les tables (sur chaque environnement, local et production) avec les scripts du dossier `sql`, dans cet ordre à cause des clés étrangères :

```
mysql -u <utilisateur> -p rpg_stories_db < sql/users.sql
mysql -u <utilisateur> -p rpg_stories_db < sql/sagas.sql
mysql -u <utilisateur> -p rpg_stories_db < sql/characters.sql
mysql -u <utilisateur> -p rpg_stories_db < sql/campaigns.sql
mysql -u <utilisateur> -p rpg_stories_db < sql/stories.sql
```

Créer un premier administrateur (avec le hash généré par PHP) puis gérer les autres comptes depuis la page Paramètres :

```
php -r "echo password_hash('MotDePasseProvisoire', PASSWORD_DEFAULT);"
```

```sql
INSERT INTO users (login, password, level, created_at, created_by, is_active)
VALUES ('admin', '<hash généré>', 1, NOW(), 0, 1);

UPDATE users SET created_by = id WHERE login = 'admin';
```

### 4. Configuration du back-end

Configurer le fichier _.env_ dans le dossier api avec les identifiants de base de données locale et le domaine du site.

### 5. Lancement en développement

<u>Back-end :</u>

Déployer le dossier api sur le serveur local PHP (ex : WAMP, XAMPP...).

<u>Front-end :</u>

```
cd app
npm run dev
```

### 6. Déploiement

Configurer le fichier _.env.production_ dans le dossier api avec les identifiants de base de données de production et le domaine du site.

Utiliser ensuite le script PowerShell pour automatiser le déploiement : **deploy.ps1**. Dans une console lancer la commande puis faire le choix de version :

```
.\deploy.ps1
```

A la fin du déploiement le dossier est ouvert dans l'explorateur, il faut supprimer le dossier existant sur le serveur puis coller le nouveau.

## Scripts disponibles dans le dossier app

### `npm run dev`

Lance l'application en mode développement.

### `npm run build`

Construit l'application pour la production.

### `npm run preview`

Simule un déploiement local comme en production.

### `npm run lint`

Vérifie la qualité du code.

### `npm run lint:fix`

Corrige automatiquement les erreurs de lint.

### `npm run init:env`

Génère les fichiers d'environnement .env.

### `npm install`

Installe les dépendances de l'application.

## Contact

Pour toute question ou suggestion, n'hésitez pas à ouvrir une issue sur GitHub ou à contacter le mainteneur du projet.

## Documentation

[Vite](https://vite.dev/)
[Guide / Getting Started](https://vite.dev/guide/)
[Configuration](https://vite.dev/config/)
[React documentation](https://reactjs.org/)
[React-Bootstrap](https://react-bootstrap.netlify.app/)
[React Icons](https://react-icons.github.io/react-icons/)
