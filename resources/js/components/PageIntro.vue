<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowLeft } from '@lucide/vue';

defineProps<{ title: string; description: string }>();
</script>

<template>
    <div>
        <Link
            href="/"
            class="inline-flex items-center gap-2 text-sm text-slate-500 hover:text-slate-900"
        >
            <ArrowLeft class="size-4" />
            Retour à l'accueil
        </Link>
        <h1 class="mt-6 text-4xl font-semibold">{{ title }}</h1>
        <p class="mt-3 text-lg text-slate-500">{{ description }}</p>
    </div>
</template>
