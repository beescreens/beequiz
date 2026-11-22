# BeeQuiz

BeeQuiz est un prototype pédagogique composé de cinq écrans frontend : accueil,
connexion, création d'un quiz, import d'un quiz et accès à une session. Pour
l'instant, ces écrans sont des maquettes : les formulaires et les actions ne
communiquent avec aucun backend.

## Technologies

- **Laravel 13 / PHP 8.3** : serveur web et définition des URLs.
- **Inertia.js** : fait le lien entre les routes Laravel et les pages Vue; il
  évite d'avoir à créer une API séparée pour ce prototype.
- **Vue 3 / TypeScript** : composants et écrans du navigateur.
- **Tailwind CSS 4** : classes de style utilisées dans les fichiers Vue.
- **Lucide Vue** : icônes de l'interface.
- **Vite Plus** : serveur frontend de développement, vérification TypeScript et
  compilation des fichiers pour la production.

## Parcours d'une page

Pour afficher `/quizz/create`, le parcours est le suivant :

1. `routes/web.php` associe l'URL à la page Inertia `quizz/Create`.
2. Laravel répond avec le document de base `resources/views/app.blade.php`.
3. Le document charge `resources/js/app.ts` et `resources/css/app.css` grâce à
   Vite.
4. Inertia charge `resources/js/pages/quizz/Create.vue`.
5. `resources/js/app.ts` applique `PublicLayout.vue` autour de la page.

Les liens Inertia permettent ensuite de passer d'un écran à l'autre sans
recharger toute la page. Laravel sert les écrans, mais aucune logique métier
n'est encore implémentée.

## Où modifier quoi ?

| Emplacement                                   | Rôle                                                                 |
| --------------------------------------------- | -------------------------------------------------------------------- |
| `routes/web.php`                              | URLs et association entre une URL et une page Inertia                |
| `resources/js/pages/`                         | Les cinq écrans                                                      |
| `resources/js/layouts/PublicLayout.vue`       | En-tête et cadre partagés                                            |
| `resources/js/components/home/ActionCard.vue` | Carte d'action réutilisable de l'accueil                             |
| `resources/js/components/PageIntro.vue`       | Titre et lien de retour des pages secondaires                        |
| `resources/js/app.ts`                         | Démarrage d'Inertia et layout commun                                 |
| `resources/views/app.blade.php`               | Document HTML racine rendu par Laravel                               |
| `resources/css/app.css`                       | Point d'entrée Tailwind CSS                                          |
| `vite.config.ts`                              | Plugins et entrées compilées par Vite                                |
| `app/Http/Controllers/`, `app/Models/`        | Dossiers réservés au futur backend; pas de logique quiz actuellement |
| `database/migrations/`                        | Dossier réservé au futur schéma; aucune migration quiz actuellement  |

Les dossiers standards du projet restent disponibles pour la suite, même quand
ils sont vides. Les pages actuelles n'ont pas besoin de lire ni d'écrire dans
SQLite.

## Ajouter une page frontend

Exemple : ajouter une page « Historique » sous `/quizz/history`.

1. Créer `resources/js/pages/quizz/History.vue` :

    ```vue
    <script setup lang="ts">
    import { Head } from "@inertiajs/vue3";
    import PageIntro from "@/components/PageIntro.vue";
    </script>

    <template>
        <Head title="Historique" />
        <PageIntro title="Historique" description="Retrouvez vos quiz." />
    </template>
    ```

2. Déclarer la route dans le groupe `quizz` de `routes/web.php` :

    ```php
    Route::inertia('history', 'quizz/History')->name('history');
    ```

3. Pour ajouter un lien vers cette page, utiliser Inertia dans un composant Vue :

    ```vue
    <Link href="/quizz/history">Historique</Link>
    ```

Le nom donné à `Route::inertia()` doit correspondre exactement au chemin du
fichier sous `resources/js/pages/`, casse comprise. Les pages utilisent déjà
`PublicLayout`; il n'est pas nécessaire de modifier `app.ts` pour chacune.
`PageIntro` est facultatif : il sert seulement à réutiliser la présentation des
pages secondaires.

## Ajouter de l'interactivité frontend

Pour une interaction temporaire dans le navigateur, utiliser Vue, par exemple
`ref()` ou `computed()` dans le bloc `<script setup lang="ts">` d'une page.
Cela ne sauvegarde pas les données : un rechargement peut les faire disparaître.

La page de connexion actuelle est elle aussi visuelle. Son bouton ne vérifie
aucun identifiant et aucune session utilisateur n'est créée.

## Ajouter du backend plus tard

Quand une fonctionnalité devra réellement sauvegarder ou charger des données,
le flux pourra évoluer ainsi :

1. Définir les données avec un modèle Laravel dans `app/Models/` et une
   migration dans `database/migrations/`.
2. Ajouter un contrôleur dans `app/Http/Controllers/` pour la logique serveur
   et la validation.
3. Remplacer la route statique `Route::inertia()` par une route de contrôleur.
   Le contrôleur pourra charger des données puis les envoyer à Vue avec
   `Inertia::render('quizz/History', ['quizz' => $quizz])`.
4. Dans Vue, recevoir les données en props et envoyer un formulaire avec
   `Form` ou `useForm` de `@inertiajs/vue3`.
5. Décider alors explicitement de la base de données et de ses migrations.

Avec Inertia, le navigateur communique avec Laravel et reçoit la page ainsi que
ses données. Une API REST séparée n'est utile que si un autre client, comme une
application mobile, doit aussi utiliser ces données. Aucune de ces étapes
backend n'est commencée dans le prototype actuel.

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
npm run types:check
npm run build
```

`npm run dev` lance Vite pour le développement; `npm run build` compile les
assets. `npm run types:check` vérifie les types Vue/TypeScript, ce n'est pas une
suite de tests.
