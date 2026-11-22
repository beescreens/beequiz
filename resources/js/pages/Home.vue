<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Download, Settings, Users } from '@lucide/vue';
import ActionCard from '@/components/home/ActionCard.vue';

const actions = [
    {
        href: '/quizz/create',
        eyebrow: 'Commencer de zéro',
        title: 'Créer un quiz',
        description:
            'Configurez un quiz adapté à votre cours et choisissez son déroulement.',
        icon: Settings,
        tone: 'teal',
        tags: ['Session', 'Évaluation', 'Exercice'],
    },
    {
        href: '/quizz/import',
        eyebrow: 'Utiliser un fichier',
        title: 'Importer',
        description:
            'Ajoutez un quiz existant depuis un fichier Markdown, YAML ou une URL publique.',
        icon: Download,
        tone: 'amber',
        tags: ['.md', '.yaml', 'URL'],
    },
    {
        href: '/sessions/join',
        eyebrow: 'Vous avez un code ?',
        title: 'Rejoindre une session',
        description:
            "Accédez directement au quiz avec le code communiqué par l'enseignant·e.",
        icon: Users,
        tone: 'slate',
        note: 'Sans créer de compte',
    },
] as const;
</script>

<template>
    <Head title="Accueil" />

    <p class="text-xs font-semibold tracking-widest text-teal-700 uppercase">
        HEIG-VD · Outil pédagogique
    </p>
    <h1 class="mt-4 text-6xl font-light tracking-tight">
        Que souhaitez-vous faire ?
    </h1>
    <p class="mt-4 text-lg text-slate-500">
        Créez une activité, importez vos questions ou connectez-vous à votre
        espace.
    </p>

    <div class="mt-14 grid gap-6 lg:grid-cols-3">
        <ActionCard
            v-for="action in actions"
            :key="action.href"
            v-bind="action"
            :tags="'tags' in action ? [...action.tags] : []"
        />
    </div>
</template>
