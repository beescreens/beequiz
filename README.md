# BeeQuiz

BeeQuiz est un prototype pédagogique composé de cinq écrans frontend : accueil,
connexion, création d'un quiz, import d'un quiz et accès à une session.

## Technologies

- **Laravel 13 / PHP 8.3+** _(PHP 8.5 dans le Dev Container)_ : serveur web, routage, persistance et broadcasting.
- **Livewire 4** : composants Single-File (`resources/views/pages/⚡*.blade.php`) rendus côté serveur.
- **Flux UI & Tailwind CSS 4** : composants d'interface et styles.
- **Vite Plus** : serveur de développement frontend (HMR), compilation des assets et vérification (`vp check`).
- **SQLite** : base de données locale (`database/database.sqlite`).
- **Laravel Reverb & Laravel Echo** : synchronisation temps réel des sessions de quiz par WebSockets.

## Routes principales

| URL                      | Nom                     | Description                                   |
| ------------------------ | ----------------------- | --------------------------------------------- |
| `/home`                  | `home`                  | Page d'accueil et accès rapide à une session  |
| `/login`                 | `login`                 | Connexion (prototype UI)                      |
| `/quiz/create`           | `quiz.create`           | Création d'un quiz et de ses paramètres       |
| `/quiz/create/questions` | `quiz.create.questions` | Édition des questions avant lancement         |
| `/quiz/import`           | `quiz.import`           | Import d'un quiz au format Markdown           |
| `/quiz/session/{code?}`  | `quiz.session`          | Session de quiz interactive (hôte et joueurs) |

## Structure du projet

| Emplacement                                    | Rôle                                                      |
| ---------------------------------------------- | --------------------------------------------------------- |
| `routes/web.php`                               | Définition des routes Livewire                            |
| `resources/views/pages/`                       | Composants Single-File Livewire 4 (`⚡*.blade.php`)       |
| `resources/views/layouts/`                     | Layout HTML partagé (`app.blade.php`)                     |
| `resources/css/app.css`                        | Point d'entrée Tailwind CSS et Flux                       |
| `resources/js/`                                | Point d'entrée JS et client Laravel Echo / Reverb         |
| `app/Models/`, `app/Services/`                 | Modèle `Quiz`, stockage, gestion de session et parseur MD |
| `app/Events/`                                  | Événements diffusés en temps réel via Reverb              |
| `database/migrations/`                         | Migrations SQLite                                         |
| `config/broadcasting.php`, `config/reverb.php` | Configuration du broadcasting et de Reverb                |

## Démarrer en local

### Avec le Dev Container (recommandé)

Ouvrir le projet dans VS Code puis lancer **Reopen in Container**. Le script `.devcontainer/post-create.sh` installe automatiquement les dépendances PHP/Node, génère `.env` et `APP_KEY`, puis initialise la base SQLite.

### Sans Dev Container

Prérequis : PHP 8.3+ (`pdo_sqlite`, `pcntl`), Composer, Node.js et npm.

```sh
composer setup
```

`composer setup` installe les dépendances Composer et npm, crée `.env` depuis `.env.example` si nécessaire, génère la clé d'application, crée `database/database.sqlite`, exécute les migrations et compile les assets.

### Lancer le serveur de développement

```sh
composer dev
```

`composer dev` exécute `php artisan dev`, qui démarre les services de développement sur les ports suivants :

| Port   | Service        | Rôle                                                     |
| ------ | -------------- | -------------------------------------------------------- |
| `8000` | Laravel        | Application web principale (`http://localhost:8000`)     |
| `5173` | Vite           | Assets CSS/JS et Hot Module Replacement en développement |
| `8080` | Laravel Reverb | Serveur WebSocket pour la synchronisation temps réel     |

### Commandes utiles

```sh
npm run dev        # Serveur Vite seul
npm run build      # Compilation des assets pour la production
npm run check      # Vérification lint & formatage (Vite Plus)
npm run check:fix  # Correction automatique du formatage
```
