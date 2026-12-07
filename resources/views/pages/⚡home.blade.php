<?php

use Livewire\Component;

new class extends Component
{
    public function create(): void
    {
        $this->redirect('/quiz/create');
    }

    public function import(): void
    {
        $this->redirect('/quiz/import');
    }
};
?>

<!-- Home page -->
<div class="min-h-[calc(100vh-4rem)] bg-slate-100">
    <section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 md:py-16">
        <flux:text class="text-sm font-black uppercase tracking-[0.18em] text-slate-500">
            Outil pédagogique
        </flux:text>

        <flux:heading size="xl" class="mt-3 font-black text-slate-900">
            Que souhaitez-vous faire ?
        </flux:heading>

        <!-- Boutons principaux -->
        <div class="mt-10 grid grid-cols-3 gap-4 items-stretch max-sm:grid-cols-1 sm:gap-6">
            <button
                wire:click="create"
                class="group flex flex-col items-start justify-start gap-4 border-2 border-slate-300 bg-white p-6 text-left shadow-sm transition-colors duration-300 hover:border-sky-300 hover:bg-sky-100 sm:p-8 md:min-h-72 md:gap-6"
            >
                <flux:heading size="lg" class="text-lg font-black leading-tight text-blue-600 sm:text-xl md:text-2xl">
                    Créer un quiz
                </flux:heading>
                <flux:text class="text-sm font-medium text-slate-600 sm:text-base">
                    Concevez une activité adaptée à votre cours.
                </flux:text>
                <flux:badge class="mt-auto rounded-lg border-none bg-slate-200 px-4 py-2 text-sm font-black text-slate-900 sm:text-base">
                    Partir de zéro
                </flux:badge>
            </button>

            <button
                wire:click="import"
                class="group flex flex-col items-start justify-start gap-4 border-2 border-slate-300 bg-white p-6 text-left shadow-sm transition-colors duration-300 hover:border-sky-300 hover:bg-sky-100 sm:p-8 md:min-h-72 md:gap-6"
            >
                <flux:heading size="lg" class="text-lg font-black leading-tight text-amber-600 sm:text-xl md:text-2xl">
                    Importer un quiz
                </flux:heading>
                <flux:text class="text-sm font-medium text-slate-600 sm:text-base">
                    Reprenez un quiz déjà préparé.
                </flux:text>
                <div class="mt-auto flex flex-wrap items-center gap-2">
                    <flux:badge class="rounded-md border-none bg-slate-200 px-2 py-1 text-sm font-black text-slate-900 sm:px-3 sm:py-2 sm:text-base">.md</flux:badge>
                    <flux:badge class="rounded-md border-none bg-slate-200 px-2 py-1 text-sm font-black text-slate-900 sm:px-3 sm:py-2 sm:text-base">.yaml</flux:badge>
                    <flux:badge class="rounded-md border-none bg-slate-200 px-2 py-1 text-sm font-black text-slate-900 sm:px-3 sm:py-2 sm:text-base">URL</flux:badge>
                </div>
            </button>

            <flux:modal.trigger name="join-session">
                <button
                    class="group flex flex-col items-start justify-start gap-4 border-2 border-slate-300 bg-white p-6 text-left shadow-sm transition-colors duration-300 hover:border-sky-300 hover:bg-sky-100 sm:p-8 md:min-h-72 md:gap-6"
                >
                    <flux:heading size="lg" class="text-lg font-black leading-tight text-emerald-600 sm:text-xl md:text-2xl">
                        Rejoindre une session
                    </flux:heading>
                    <flux:text class="text-sm font-medium text-slate-600 sm:text-base">
                        Entrez le code communiqué par l’enseignant.
                    </flux:text>
                    <flux:badge class="mt-auto rounded-lg border-none bg-slate-200 px-4 py-2 text-sm font-black text-slate-900 sm:text-base">
                        J’ai un code
                    </flux:badge>
                </button>
            </flux:modal.trigger>

        </div>
    </section>

    <!-- Session code -->
    <flux:modal name="join-session" class="md:w-96">
        <form
            method="GET"
            action="{{ route('quiz.session') }}"
            x-on:submit.prevent="window.location.href = '{{ route('quiz.session') }}' + '?code=' + encodeURIComponent($el.sessionCode.value)"
        >
            <div>
                <flux:heading size="lg">Rejoindre une session</flux:heading>
                <flux:text class="mt-2">Entrez le code à six caractères communiqué par votre enseignant·e.</flux:text>
            </div>
            <flux:input name="sessionCode" label="Code de session" placeholder="K4-Q9P" maxlength="6" required class="font-mono uppercase" />
            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">Rejoindre le quiz <span aria-hidden="true">→</span></flux:button>
            </div>
        </form>
    </flux:modal>
</div>
