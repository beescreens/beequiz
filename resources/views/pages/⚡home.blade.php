<?php

use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public string $sessionCode = '';

    public function joinSession(): void
    {
        $this->resetValidation('sessionCode');
        $code = strtoupper(trim($this->sessionCode));

        if ($code === '') {
            $this->redirectRoute('quiz.session');

            return;
        }

        if (strlen($code) !== 6) {
            $this->addError('sessionCode', 'Le code doit contenir 6 caractères.');

            return;
        }

        $this->redirectRoute('quiz.session', ['code' => $code]);
    }

    public function render(): View
    {
        return $this->view()->title('Accueil');
    }
};
?>

@php
    $cardClass = 'flex min-h-64 flex-col border border-slate-300 bg-white p-6 text-left shadow-sm transition hover:border-blue-300 hover:bg-blue-50 md:min-h-72';
@endphp

<section class="mx-auto w-full max-w-6xl px-6 py-12">
    <p class="text-sm font-semibold uppercase tracking-widest text-slate-500">
        Outil pédagogique
    </p>

    <h1 class="mt-2 text-3xl font-bold text-slate-900">
        Que souhaitez-vous faire ?
    </h1>

    <div class="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
        <a href="{{ route('quiz.create') }}" class="{{ $cardClass }}">
            <h2 class="text-2xl font-bold text-blue-600">Créer un quiz</h2>
            <p class="mt-4 text-slate-600">Concevez une activité adaptée à votre cours.</p>
            <span class="mt-auto rounded-md bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-900">
                Partir de zéro
            </span>
        </a>

        <a href="{{ route('quiz.import') }}" class="{{ $cardClass }}">
            <h2 class="text-2xl font-bold text-amber-600">Importer un quiz</h2>
            <p class="mt-4 text-slate-600">Reprenez un quiz déjà préparé.</p>
            <div class="mt-auto flex gap-2">
                <span class="rounded-md bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-900">.md</span>
                <span class="rounded-md bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-900">.yaml</span>
                <span class="rounded-md bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-900">URL</span>
            </div>
        </a>

        <flux:modal.trigger name="join-session">
            <button type="button" class="{{ $cardClass }} w-full">
                <h2 class="text-2xl font-bold text-emerald-600">Rejoindre une session</h2>
                <p class="mt-4 text-slate-600">Entrez le code communiqué par l’enseignant.</p>
                <span class="mt-auto rounded-md bg-slate-200 px-3 py-2 text-sm font-semibold text-slate-900">
                    J’ai un code
                </span>
            </button>
        </flux:modal.trigger>
    </div>

    <flux:modal name="join-session" class="md:w-96">
        <form wire:submit="joinSession" class="space-y-4">
            <div>
                <flux:heading size="lg">Rejoindre une session</flux:heading>
                <flux:text class="mt-2">
                    Entrez le code à six caractères communiqué par votre enseignant·e.
                </flux:text>
            </div>

            <flux:input
                wire:model="sessionCode"
                label="Code de session"
                placeholder="QX7K2M"
                maxlength="6"
                required
                class="font-mono uppercase tracking-widest"
            />

            <div class="flex justify-end">
                <flux:button type="submit" variant="primary">
                    Rejoindre le quiz <span aria-hidden="true">→</span>
                </flux:button>
            </div>
        </form>
    </flux:modal>
</section>
