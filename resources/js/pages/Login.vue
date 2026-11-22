<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
</script>

<template>
    <Head title="Se connecter" />

    <h1 class="text-4xl font-semibold">Se connecter</h1>
    <p class="mt-3 text-lg text-slate-500">Accédez à votre espace BeeQuiz.</p>

    <div class="mt-8 max-w-md space-y-5">
        <div class="space-y-2">
            <label for="email" class="block text-sm font-medium"
                >Adresse e-mail</label
            >
            <input
                id="email"
                name="email"
                type="email"
                autocomplete="username"
                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3"
            />
        </div>

        <div class="space-y-2">
            <label for="password" class="block text-sm font-medium"
                >Mot de passe</label
            >
            <input
                id="password"
                name="password"
                type="password"
                autocomplete="current-password"
                class="w-full rounded-lg border border-slate-300 bg-white px-4 py-3"
            />
        </div>

        <button
            type="button"
            class="rounded-lg bg-teal-700 px-5 py-3 font-medium text-white hover:bg-teal-800"
        >
            Se connecter
        </button>
        <p class="text-sm text-slate-500">
            La connexion sera ajoutée plus tard.
        </p>
    </div>
</template>
