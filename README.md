# BeeQuiz

BeeQuiz est un prototype pédagogique composé de cinq écrans frontend : accueil,
connexion, création d'un quiz, import d'un quiz et accès à une session.

## Technologies

- **Laravel 13 / PHP 8.3** : serveur web et définition des URLs.
- **Livewire 4** : composants serveur interactifs rendus depuis Laravel, sans
  API séparée pour ce prototype.
- **Flux** : bibliothèque de composants UI pour Livewire.
- **Tailwind CSS 4** : classes de style utilisées dans les vues Blade.
- **Vite Plus** : serveur frontend de développement et compilation des assets.

## Parcours d'une page

Pour afficher `/quizz/create`, le parcours est le suivant :

1. `routes/web.php` associe l'URL au composant Livewire `App\Livewire\Quizz\Create`.
2. Laravel rend le layout `resources/views/layouts/app.blade.php`.
3. Le layout charge `resources/css/app.css` grâce à Vite et initialise Flux.
4. Le composant Livewire rend sa vue Blade
   `resources/views/livewire/quizz/create.blade.php`.

| Emplacement                                   | Rôle                                                                 |
| --------------------------------------------- | -------------------------------------------------------------------- |
| `routes/web.php`                              | URLs et association entre une URL et un composant Livewire           |
| `app/Livewire/`                               | Composants Livewire des écrans                                       |
| `resources/views/livewire/`                   | Vues Blade des composants Livewire                                   |
| `resources/views/layouts/app.blade.php`       | Layout HTML racine partagé                                            |
| `resources/css/app.css`                       | Point d'entrée Tailwind CSS                                          |
| `vite.config.ts`                              | Plugins et entrées compilées par Vite                                |
| `app/Http/Controllers/`, `app/Models/`        | Dossiers réservés au futur backend; pas de logique quiz actuellement |
| `database/migrations/`                        | Dossier réservé au futur schéma; aucune migration quiz actuellement  |

Les dossiers standards du projet restent disponibles pour la suite, même quand
ils sont vides. Les pages actuelles n'ont pas besoin de lire ni d'écrire dans
SQLite.

## Ajouter une page frontend

Exemple : ajouter une page « Historique » sous `/quizz/history`.

1. Créer le composant Livewire `app/Livewire/Quizz/History.php` :

    ```php
    <?php

    namespace App\Livewire\Quizz;

    use Livewire\Component;

    class History extends Component
    {
        public function render()
        {
            return view('livewire.quizz.history')->title('Historique');
        }
    }
    ```

2. Créer la vue `resources/views/livewire/quizz/history.blade.php` :

    ```blade
    <div>
        <h1 class="text-4xl font-semibold">Historique</h1>
        <p class="mt-3 text-lg text-slate-500">Retrouvez vos quiz.</p>
    </div>
    ```

3. Déclarer la route dans le groupe `quizz` de `routes/web.php` :

    ```php
    Route::livewire('history', History::class)->name('history');
    ```

## Ajouter de l'interactivité frontend

Pour une interaction dans le navigateur, utiliser Livewire : propriétés publiques,
actions, validation et composants réactifs côté serveur. Pour des comportements
légers côté client, Alpine.js (inclus avec Livewire/Flux) peut être utilisé.

Les formulaires actuels sont visuels. Aucun identifiant n'est vérifié et aucune
session utilisateur n'est créée.

## Ajouter du backend plus tard

Quand une fonctionnalité devra réellement sauvegarder ou charger des données,
le flux pourra évoluer ainsi :

1. Définir les données avec un modèle Laravel dans `app/Models/` et une
   migration dans `database/migrations/`.
2. Ajouter la logique métier dans des services ou actions, puis l'exposer via
   des composants Livewire ou des contrôleurs selon le besoin.
3. Valider les entrées utilisateur dans les composants Livewire ou des Form
   Requests.
4. Décider alors explicitement de la base de données et de ses migrations.

Avec Livewire, le navigateur communique avec Laravel via des requêtes AJAX
gérées par le framework. Une API REST séparée n'est utile que si un autre
client, comme une application mobile, doit aussi utiliser ces données. Aucune
de ces étapes backend n'est commencée dans le prototype actuel.

## Démarrer en local

Prérequis : PHP 8.3+, Composer, Node.js et npm.

Après avoir récupéré le projet :

```sh
composer setup
composer dev
```

`composer setup` installe les dépendances, crée `.env` si nécessaire, génère la
clé Laravel et compile le frontend. `composer dev` lance les processus de
développement configurés pour le projet.

Commandes frontend utiles :

```sh
npm run dev
npm run build
npm run check
```

`npm run dev` lance Vite pour le développement; `npm run build` compile les
assets. `npm run check` exécute les vérifications configurées.
