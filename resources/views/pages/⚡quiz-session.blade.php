<?php

use App\Services\QuizSessionStore;
use Livewire\Component;

new class extends Component
{
    public array $quiz = [];
    public array $questions = [];
    public array $responses = [];
    public int $currentQuestion = -1;
    public bool $finished = false;

    public ?string $code = null;
    public ?string $participantId = null;
    public bool $sessionFound = false;
    public string $joinCode = '';
    public ?string $error = null;
    public bool $isOwner = false;
    public string $newOwnerToken = '';

    public function mount(): void
    {
        $createdOwner = session()->pull('new_quiz_owner', []);
        $this->participantId = session()->get('quiz_participant_id');

        if (! $this->participantId) {
            $this->participantId = (string) str()->uuid();
            session()->put('quiz_participant_id', $this->participantId);
        }

        $this->code = request()->query('code')
            ? strtoupper((string) request()->query('code'))
            : null;

        if (($createdOwner['code'] ?? null) === $this->code) {
            $this->newOwnerToken = (string) ($createdOwner['token'] ?? '');
        }

        if (! $this->code) {
            return;
        }

        $session = app(QuizSessionStore::class)->find($this->code);

        if ($session === null) {
            $this->error = 'Session introuvable. Vérifiez le code et réessayez.';
            return;
        }

        $this->sessionFound = true;
        $this->quiz = $session->quiz ?? [];
        $this->questions = $this->questionsForParticipants($session->questions ?? []);
        $this->finished = $session->isFinished();
        $this->responses = ($session->responses ?? [])[$this->participantId] ?? [];
        $this->isOwner = $this->isOwnerSession();
    }

    public function hydrate(): void
    {
        if (! $this->code || $this->finished || ! $this->sessionFound) {
            return;
        }

        $session = app(QuizSessionStore::class)->find($this->code);

        if ($session && $session->isFinished()) {
            $this->finished = true;
            $this->currentQuestion = -1;
        }
    }

    public function joinSession(): void
    {
        $code = strtoupper(trim($this->joinCode));

        if (strlen($code) !== 6) {
            $this->error = 'Le code doit contenir 6 caractères.';
            return;
        }

        if (! app(QuizSessionStore::class)->exists($code)) {
            $this->error = 'Aucune session ne correspond à ce code.';
            return;
        }

        $this->redirectRoute('quiz.session', ['code' => $code]);
    }

    public function claimOwnership(string $token): bool
    {
        $session = $this->code
            ? app(QuizSessionStore::class)->find($this->code)
            : null;

        if (! $session || ! app(QuizSessionStore::class)->hasValidOwnerToken($session, trim($token))) {
            $this->error = 'Jeton propriétaire invalide.';
            return false;
        }

        session()->put('quiz_session_owner_'.$session->code, true);
        $this->isOwner = true;
        $this->error = null;

        return true;
    }

    public function selectAnswer(int $questionIndex, int $answerIndex): void
    {
        if ($this->finished) {
            return;
        }

        if (! isset($this->questions[$questionIndex]['answers'][$answerIndex])) {
            return;
        }

        $this->responses[$questionIndex] = $answerIndex;
        $this->persistResponses();
    }

    public function updatedResponses(): void
    {
        $this->persistResponses();
    }

    protected function persistResponses(): void
    {
        if (! $this->code || $this->finished || ! $this->sessionFound || ! $this->participantId) {
            return;
        }

        $store = app(QuizSessionStore::class);
        $session = $store->find($this->code);

        if (! $session) {
            return;
        }

        $store->saveResponse($session, $this->participantId, $this->responses);
    }

    public function selectQuestion(int $index): void
    {
        if ($this->finished) {
            return;
        }

        if (array_key_exists($index, $this->questions)) {
            $this->currentQuestion = $index;
        }
    }

    public function showIntroduction(): void
    {
        if ($this->finished) {
            return;
        }

        $this->currentQuestion = -1;
    }

    public function nextQuestion(): void
    {
        if ($this->finished) {
            return;
        }

        if ($this->currentQuestion < 0) {
            if ($this->questions !== []) {
                $this->currentQuestion = 0;
            }

            return;
        }

        if (isset($this->questions[$this->currentQuestion + 1])) {
            $this->currentQuestion++;
        }
    }

    public function previousQuestion(): void
    {
        if ($this->finished) {
            return;
        }

        if ($this->currentQuestion <= 0) {
            $this->currentQuestion = -1;
            return;
        }

        $this->currentQuestion--;
    }

    public function finishQuiz(): void
    {
        if (! $this->code || ! $this->isOwnerSession()) {
            $this->error = 'Seul le propriétaire peut terminer le quiz.';
            return;
        }

        $store = app(QuizSessionStore::class);
        $session = $store->find($this->code);

        if ($session) {
            $store->finish($session);
        }

        $this->finished = true;
        $this->currentQuestion = -1;
    }

    private function isOwnerSession(): bool
    {
        return $this->code !== null
            && (bool) session()->get('quiz_session_owner_'.$this->code, false);
    }

    private function questionsForParticipants(array $questions): array
    {
        foreach ($questions as &$question) {
            if (! is_array($question) || ! is_array($question['answers'] ?? null)) {
                continue;
            }

            foreach ($question['answers'] as &$answer) {
                if (is_array($answer)) {
                    unset($answer['correct']);
                }
            }
            unset($answer);
        }
        unset($question);

        return $questions;
    }
};

?>

@php
    $settings = $quiz['settings'] ?? [];
    $durationLabels = ['no_limit' => 'Sans limite', '60' => '1 minute', '120' => '2 minutes', '300' => '5 minutes'];
    $orderLabels = ['defined' => 'Ordre défini', 'random' => 'Aléatoire'];
    $resultLabels = ['after_each' => 'Après chaque question', 'at_end' => 'À la fin du quiz', 'hidden' => 'Masqués'];
    $duration = (string) ($settings['duration'] ?? 'no_limit');
    $questionCount = count($questions);
    $question = $questions[$currentQuestion] ?? null;
    $allowFinish = (bool) ($settings['allowFinish'] ?? true);
@endphp

<div
    class="min-h-[calc(100vh-4rem)] bg-slate-100 text-slate-900"
    wire:poll.10s
    x-data
    @if ($sessionFound)
        x-init="const token = localStorage.getItem('beequiz-owner-{{ $code }}'); if (token) $wire.claimOwnership(token)"
    @endif
>
    <main class="mx-auto flex min-h-[calc(100vh-4rem)] w-full max-w-7xl flex-col px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        @if (! $sessionFound)
            {{-- Formulaire de jointure --}}
            <section class="flex flex-1 items-center justify-center py-8">
                <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                    <p class="text-xs font-black uppercase tracking-[0.18em] text-teal-700">Rejoindre une session</p>
                    <flux:heading size="lg" class="mt-2 text-2xl font-bold">Entrez votre code</flux:heading>
                    <flux:text class="mt-2 text-sm text-slate-500">Demandez le code à l'enseignant qui a démarré le quiz.</flux:text>

                    <form wire:submit="joinSession" class="mt-6 space-y-4">
                        <flux:input
                            wire:model="joinCode"
                            label="Code de session"
                            placeholder="Ex : QX7K2M"
                            maxlength="6"
                            required
                            autofocus
                            class="font-mono uppercase tracking-widest"
                        />

                        @if ($error)
                            <p class="text-sm font-semibold text-rose-600">{{ $error }}</p>
                        @endif

                        <flux:button type="submit" variant="primary" class="w-full">Rejoindre</flux:button>
                    </form>
                </div>
            </section>
        @else
            @if ($newOwnerToken !== '')
                <section
                    class="mb-5 rounded-xl border border-teal-200 bg-teal-50 p-4"
                    x-data
                    x-init="localStorage.setItem('beequiz-owner-{{ $code }}', '{{ $newOwnerToken }}')"
                >
                    <p class="text-sm font-bold text-teal-900">Votre jeton propriétaire</p>
                    <p class="mt-1 text-sm text-teal-800">Il est enregistré dans ce navigateur. Gardez-le pour récupérer vos droits depuis un autre appareil.</p>
                    <code class="mt-3 block break-all rounded-lg bg-white p-3 font-mono text-sm text-slate-900">{{ $newOwnerToken }}</code>
                </section>
            @endif

            {{-- Barre de contexte --}}
            <div class="flex h-14 shrink-0 items-center justify-between gap-4 border-b border-slate-200">
                <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                    @if ($finished)
                        <p class="text-xs font-black uppercase tracking-[0.18em] text-slate-500">Quiz terminé</p>
                    @elseif ($currentQuestion >= 0 && $question)
                        <p class="text-xs font-black uppercase tracking-[0.18em] text-teal-700">Question {{ $currentQuestion + 1 }}</p>
                        <p class="text-xs font-bold text-slate-400" aria-hidden="true">·</p>
                        <p class="text-xs font-bold text-slate-500">{{ $question['points'] ?? 1 }} pt</p>
                    @endif
                </div>
                <div class="flex items-center gap-2">
                    @unless ($isOwner)
                        <details class="relative">
                            <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-white">Propriétaire ?</summary>
                            <form
                                x-data="{ token: '' }"
                                x-on:submit.prevent="$wire.claimOwnership(token).then(verified => { if (verified) { localStorage.setItem('beequiz-owner-{{ $code }}', token); token = ''; } })"
                                class="absolute right-0 z-10 mt-2 w-72 rounded-lg border border-slate-200 bg-white p-4 shadow-lg"
                            >
                                <label for="owner-token" class="block text-xs font-semibold text-slate-700">Jeton propriétaire</label>
                                <input
                                    id="owner-token"
                                    type="password"
                                    x-model="token"
                                    autocomplete="off"
                                    required
                                    class="mt-2 w-full rounded-md border-slate-300 text-sm"
                                >
                                @if ($error)
                                    <p class="mt-2 text-xs font-semibold text-rose-600">{{ $error }}</p>
                                @endif
                                <button type="submit" class="mt-3 w-full rounded-lg bg-teal-700 px-3 py-2 text-sm font-bold text-white hover:bg-teal-800">Déverrouiller</button>
                            </form>
                        </details>
                    @endunless
                    @if ($isOwner && $allowFinish && ! $finished)
                        <button
                            type="button"
                            wire:click="finishQuiz"
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-bold text-rose-700 transition hover:bg-white hover:text-rose-900"
                        >
                            Terminer le quiz
                        </button>
                    @endif
                    @if (! $finished)
                        <button
                            type="button"
                            wire:click="previousQuestion"
                            @disabled($currentQuestion < 0)
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-bold text-slate-600 transition hover:bg-white hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-30"
                        >
                            <span aria-hidden="true">←</span>
                            Précédent
                        </button>
                        <button
                            type="button"
                            wire:click="nextQuestion"
                            @disabled($questionCount === 0 || ($currentQuestion >= 0 && $currentQuestion === $questionCount - 1))
                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-bold text-teal-800 transition hover:bg-white hover:text-teal-950 disabled:cursor-not-allowed disabled:opacity-30"
                        >
                            Suivant
                            <span aria-hidden="true">→</span>
                        </button>
                    @endif
                </div>
            </div>

            @if ($finished)
                <section class="grid flex-1 content-center gap-10 py-8 lg:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.65fr)] lg:gap-16">
                    <div class="max-w-4xl">
                        <p class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1 text-xs font-black uppercase tracking-[0.18em] text-rose-700">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Quiz terminé
                        </p>
                        <flux:heading size="xl" class="mt-5 text-4xl font-black leading-[1.05] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                            {{ $quiz['title'] ?? 'Quiz sans titre' }}
                        </flux:heading>
                        @if (filled($quiz['description'] ?? null))
                            <flux:text class="mt-6 max-w-3xl text-lg leading-relaxed text-slate-600 sm:text-xl">
                                {{ $quiz['description'] }}
                            </flux:text>
                        @endif
                        <p class="mt-8 text-sm font-semibold text-slate-500">Vous ne pouvez plus répondre à ce quiz.</p>
                    </div>

                    <aside class="self-center lg:border-l lg:border-slate-300 lg:pl-10">
                        <p class="border-b border-slate-300 pb-3 text-xs font-black uppercase tracking-[0.18em] text-teal-800">Paramètres du quiz</p>
                        <dl class="mt-1 divide-y divide-slate-300">
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Durée par question</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $durationLabels[$duration] ?? 'Sans limite' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Tentatives</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $settings['attempts'] ?? 1 }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Ordre des questions</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $orderLabels[$settings['questionOrder'] ?? 'defined'] ?? 'Ordre défini' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Résultats</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $resultLabels[$settings['resultDisplay'] ?? 'after_each'] ?? 'Après chaque question' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Contrôle enseignant</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ ($settings['teacherControl'] ?? true) ? 'Activé' : 'Désactivé' }}</dd>
                            </div>
                        </dl>
                    </aside>
                </section>
            @elseif ($currentQuestion < 0)
                <section class="grid flex-1 content-center gap-10 py-8 lg:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.65fr)] lg:gap-16">
                    <div class="max-w-4xl">
                        <p class="text-xs font-black uppercase tracking-[0.2em] text-teal-700">Présentation du quiz</p>
                        <flux:heading size="xl" class="mt-5 text-4xl font-black leading-[1.05] tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                            {{ $quiz['title'] ?? 'Quiz sans titre' }}
                        </flux:heading>
                        @if (filled($quiz['description'] ?? null))
                            <flux:text class="mt-6 max-w-3xl text-lg leading-relaxed text-slate-600 sm:text-xl">
                                {{ $quiz['description'] }}
                            </flux:text>
                        @endif
                        <div class="mt-8 inline-flex items-center gap-3 text-sm font-semibold text-slate-600">
                            <span class="flex h-9 w-9 items-center justify-center rounded-full bg-teal-50 text-teal-800" aria-hidden="true">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" />
                                </svg>
                            </span>
                            <span>{{ $questionCount }} {{ $questionCount === 1 ? 'question' : 'questions' }}</span>
                        </div>
                    </div>

                    <aside class="self-center lg:border-l lg:border-slate-300 lg:pl-10">
                        <p class="border-b border-slate-300 pb-3 text-xs font-black uppercase tracking-[0.18em] text-teal-800">Paramètres du quiz</p>
                        <dl class="mt-1 divide-y divide-slate-300">
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Durée par question</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $durationLabels[$duration] ?? 'Sans limite' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Tentatives</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $settings['attempts'] ?? 1 }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Ordre des questions</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $orderLabels[$settings['questionOrder'] ?? 'defined'] ?? 'Ordre défini' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Résultats</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ $resultLabels[$settings['resultDisplay'] ?? 'after_each'] ?? 'Après chaque question' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-6 py-3.5">
                                <dt class="text-sm text-slate-500">Contrôle enseignant</dt>
                                <dd class="text-right text-sm font-bold text-slate-900">{{ ($settings['teacherControl'] ?? true) ? 'Activé' : 'Désactivé' }}</dd>
                            </div>
                        </dl>
                    </aside>
                </section>
            @elseif ($question)
                <section class="flex flex-1 flex-col justify-start pt-8">
                    <flux:heading size="lg" class="max-w-5xl text-3xl font-bold leading-tight text-slate-900 sm:text-4xl lg:text-5xl">
                        {{ $question['prompt'] ?: 'Question sans énoncé' }}
                    </flux:heading>

                    @if (in_array($question['type'] ?? '', ['Choix multiple', 'Vrai ou faux'], true) && ! empty($question['answers']))
                        <div class="mt-8 max-w-4xl divide-y divide-slate-300">
                            @foreach ($question['answers'] as $answerIndex => $answer)
                                <button
                                    type="button"
                                    wire:click="selectAnswer({{ $currentQuestion }}, {{ $answerIndex }})"
                                    aria-pressed="{{ ($responses[$currentQuestion] ?? null) === $answerIndex ? 'true' : 'false' }}"
                                    class="group flex w-full items-center gap-5 py-4 text-left transition hover:bg-white {{ ($responses[$currentQuestion] ?? null) === $answerIndex ? 'bg-teal-50' : '' }}"
                                >
                                    <span class="ml-2 flex h-8 w-8 shrink-0 items-center justify-center rounded-full border {{ ($responses[$currentQuestion] ?? null) === $answerIndex ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 text-slate-500 group-hover:border-teal-600 group-hover:text-teal-700' }} text-sm font-bold">
                                        {{ chr(65 + $answerIndex) }}
                                    </span>
                                    <span class="text-base font-medium text-slate-700 group-hover:text-slate-900 sm:text-lg">{{ $answer['text'] }}</span>
                                </button>
                            @endforeach
                        </div>
                    @elseif (($question['type'] ?? '') === 'Réponse courte')
                        <input type="text" wire:model.blur="responses.{{ $currentQuestion }}" aria-label="Votre réponse" placeholder="Saisissez votre réponse..." class="mt-8 w-full max-w-3xl border-0 border-b border-slate-300 bg-transparent px-0 py-4 text-lg text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-0">
                    @else
                        <textarea wire:model.blur="responses.{{ $currentQuestion }}" aria-label="Votre réponse" rows="3" placeholder="Écrivez votre réponse..." class="mt-8 w-full max-w-3xl resize-y border-0 border-b border-slate-300 bg-transparent px-0 py-4 text-lg text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-0"></textarea>
                    @endif
                </section>
            @endif

            @if (! $finished)
                <nav class="mt-auto border-t border-slate-200 pt-5" aria-label="Navigation des questions">
                    <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Aller à</p>
                    <div class="flex items-center gap-2 overflow-x-auto pb-2">
                        <button
                            type="button"
                            wire:click="showIntroduction"
                            aria-label="Introduction du quiz"
                            aria-current="{{ $currentQuestion < 0 ? 'step' : 'false' }}"
                            class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg transition {{ $currentQuestion < 0 ? 'text-teal-800' : 'text-slate-400 hover:text-teal-700' }}"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5 12 3l9 7.5M5 9.5V21h14V9.5" />
                            </svg>
                        </button>
                        @foreach ($questions as $index => $item)
                            <button
                                type="button"
                                wire:click="selectQuestion({{ $index }})"
                                aria-label="Aller à la question {{ $index + 1 }}"
                                aria-current="{{ $currentQuestion === $index ? 'step' : 'false' }}"
                                class="h-9 w-9 shrink-0 rounded-lg text-sm font-bold transition {{ $currentQuestion === $index ? 'bg-teal-700 text-white' : 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-teal-50 hover:text-teal-800' }}"
                            >
                                {{ $index + 1 }}
                            </button>
                        @endforeach
                    </div>
                </nav>
            @endif
        @endif
    </main>
</div>
