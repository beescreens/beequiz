<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { ArrowRight } from '@lucide/vue';
import type { Component } from 'vue';

type Tone = 'teal' | 'amber' | 'slate';

const props = withDefaults(
    defineProps<{
        href: string;
        eyebrow: string;
        title: string;
        description: string;
        icon: Component;
        tone?: Tone;
        tags?: string[];
        note?: string;
    }>(),
    { tone: 'slate', tags: () => [] },
);

const tones: Record<Tone, { card: string; icon: string; tag: string }> = {
    teal: {
        card: 'border-t-4 border-t-teal-700',
        icon: 'bg-teal-50 text-teal-700',
        tag: 'bg-teal-50 text-teal-700',
    },
    amber: {
        card: '',
        icon: 'bg-amber-100 text-amber-800',
        tag: 'bg-amber-50 text-amber-800',
    },
    slate: {
        card: 'opacity-80',
        icon: 'bg-slate-100 text-slate-500',
        tag: 'bg-slate-100 text-slate-500',
    },
};
</script>

<template>
    <Link
        :href="href"
        class="group flex min-h-[26rem] flex-col rounded-2xl border border-slate-200 bg-white p-9 shadow-sm transition hover:shadow-md"
        :class="tones[props.tone].card"
    >
        <div
            class="mb-8 flex size-16 items-center justify-center rounded-xl"
            :class="tones[props.tone].icon"
        >
            <component :is="icon" class="size-7" />
        </div>

        <p class="text-xs font-medium tracking-widest text-slate-500 uppercase">
            {{ eyebrow }}
        </p>
        <h2 class="mt-2 text-3xl font-semibold">{{ title }}</h2>
        <p class="mt-4 text-slate-500">{{ description }}</p>

        <ul v-if="tags.length" class="mt-6 flex flex-wrap gap-2">
            <li
                v-for="tag in tags"
                :key="tag"
                class="rounded-md px-3 py-1 text-xs font-semibold"
                :class="tones[props.tone].tag"
            >
                {{ tag }}
            </li>
        </ul>
        <p v-else-if="note" class="mt-6 text-sm text-slate-400">{{ note }}</p>

        <span
            class="mt-auto ml-auto flex size-12 items-center justify-center rounded-full border border-slate-200 text-slate-600 transition group-hover:translate-x-1"
        >
            <ArrowRight class="size-5" />
        </span>
    </Link>
</template>
