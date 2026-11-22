<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { User } from '@lucide/vue';
</script>

<template>
    <div class="min-h-screen bg-slate-50 text-slate-900">
        <header class="border-b border-slate-200 bg-white">
            <div
                class="mx-auto flex h-20 max-w-7xl items-center justify-between px-8"
            >
                <Link href="/" class="text-2xl font-bold">
                    Bee<span class="text-teal-400">Quiz</span>
                </Link>

                <Link
                    href="/login"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium hover:bg-slate-50"
                >
                    <User class="size-4" />
                    Se connecter
                </Link>
            </div>
        </header>

        <main class="mx-auto max-w-7xl px-8 py-16">
            <slot />
        </main>
    </div>
</template>
