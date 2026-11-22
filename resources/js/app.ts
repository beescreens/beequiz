import { createInertiaApp } from '@inertiajs/vue3';
import PublicLayout from '@/layouts/PublicLayout.vue';

const appName = 'BeeQuiz';

void createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    layout: () => PublicLayout,
    progress: {
        color: '#4B5563',
    },
});
