<?php

use App\Enums\QuestionType;
use App\Models\Quiz;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public ?string $code = null;

    public bool $sessionFound = false;

    public string $title = '';

    public ?string $description = null;

    public array $settings = [];

    public array $questions = [];

    public array $responses = [];

    public ?int $currentQuestion = null;

    public bool $finished = false;

    public bool $teacherControlled = true;

    public bool $isOwner = false;

    public string $participantId = '';

    public string $joinCode = '';

    public string $newOwnerToken = '';

    public ?string $error = null;

    public function mount(?string $code = null): void
    {
        $participantId = session()->get('quiz_participant_id');

        if (! is_string($participantId) || $participantId === '') {
            $participantId = (string) Str::uuid();
            session()->put('quiz_participant_id', $participantId);
        }

        $this->participantId = $participantId;

        $rawCode = $code ?? request()->query('code');
        $normalized = is_string($rawCode) ? strtoupper(trim($rawCode)) : '';
        $this->code = $normalized !== '' ? $normalized : null;

        $createdOwner = session()->pull('new_quiz_owner', []);
        $this->newOwnerToken = ($createdOwner['code'] ?? null) === $this->code
            ? (string) ($createdOwner['token'] ?? '')
            : '';

        $this->loadSession();
    }

    public function joinSession(): void
    {
        $normalized = strtoupper(trim($this->joinCode));

        if (strlen($normalized) !== 6) {
            $this->error = 'Le code doit contenir 6 caractères.';

            return;
        }

        if (! Quiz::findByCode($normalized)) {
            $this->error = 'Aucune session ne correspond à ce code.';

            return;
        }

        $this->redirectRoute('quiz.session', ['code' => $normalized]);
    }

    public function claimOwnership(string $token): bool
    {
        if (! $this->code) {
            return false;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz || ! $quiz->verifyOwnerToken($token)) {
            $this->error = 'Jeton propriétaire invalide.';

            return false;
        }

        session()->put("quiz_owner.{$quiz->code}", true);
        $this->isOwner = true;
        $this->error = null;

        return true;
    }

    public function selectAnswer(int $questionIndex, int $answerIndex): void
    {
        if (! $this->code || $this->finished) {
            return;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz || $quiz->isFinished()) {
            $this->loadSession();

            return;
        }

        if ($quiz->submitAnswer($this->participantId, $questionIndex, $answerIndex)) {
            $this->responses[$questionIndex] = $answerIndex;
        }
    }

    public function updatedResponses(mixed $value, string $key): void
    {
        if (! $this->code || $this->finished || ! ctype_digit($key)) {
            return;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz || $quiz->isFinished()) {
            $this->loadSession();

            return;
        }

        $quiz->submitAnswer($this->participantId, (int) $key, (string) $value);
    }

    public function selectQuestion(int $index): void
    {
        $this->navigateTo($index);
    }

    public function showIntroduction(): void
    {
        $this->navigateTo(null);
    }

    public function nextQuestion(): void
    {
        if (! $this->code || $this->finished) {
            return;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz || $quiz->isFinished()) {
            $this->loadSession();

            return;
        }

        if ($this->teacherControlled) {
            if (! $this->isOwner) {
                return;
            }

            $quiz->nextQuestion();
            $this->currentQuestion = $quiz->current_question;

            return;
        }

        $next = $this->currentQuestion === null ? 0 : $this->currentQuestion + 1;

        if ($next < count($this->questions)) {
            $this->currentQuestion = $next;
        }
    }

    public function previousQuestion(): void
    {
        if (! $this->code || $this->finished || $this->currentQuestion === null) {
            return;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz || $quiz->isFinished()) {
            $this->loadSession();

            return;
        }

        if ($this->teacherControlled) {
            if (! $this->isOwner) {
                return;
            }

            $quiz->previousQuestion();
            $this->currentQuestion = $quiz->current_question;

            return;
        }

        $this->currentQuestion = $this->currentQuestion <= 0 ? null : $this->currentQuestion - 1;
    }

    public function finishQuiz(): void
    {
        if (! $this->code || ! $this->isOwner) {
            return;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz) {
            return;
        }

        $quiz->finish();
        $this->loadSession();
    }

    public function refreshSession(): void
    {
        $this->loadSession(syncCurrentQuestion: false, syncResponses: false);
    }

    public function render(): View
    {
        return $this->view()->title($this->sessionFound ? $this->title : 'Rejoindre une session');
    }

    private function navigateTo(?int $index): void
    {
        if (! $this->code || $this->finished) {
            return;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz || $quiz->isFinished()) {
            $this->loadSession();

            return;
        }

        if ($this->teacherControlled) {
            if (! $this->isOwner) {
                return;
            }

            $quiz->goToQuestion($index);
            $this->currentQuestion = $quiz->current_question;

            return;
        }

        $questionCount = count($this->questions);
        $this->currentQuestion = ($index !== null && $index >= 0 && $index < $questionCount) ? $index : null;
    }

    private function loadSession(bool $syncCurrentQuestion = true, bool $syncResponses = true): void
    {
        if (! $this->code) {
            $this->sessionFound = false;
            $this->error = null;

            return;
        }

        $quiz = Quiz::findByCode($this->code);

        if (! $quiz) {
            $this->sessionFound = false;
            $this->error = 'Session introuvable. Vérifiez le code et réessayez.';

            return;
        }

        $this->sessionFound = true;
        $this->code = $quiz->code;
        $this->title = $quiz->title;
        $this->description = $quiz->description;
        $this->settings = $quiz->settings ?? [];
        $this->questions = $quiz->publicQuestions();
        $this->finished = $quiz->isFinished();
        $this->teacherControlled = $quiz->teacherControlled();
        $this->isOwner = (bool) session()->get("quiz_owner.{$quiz->code}", false);
        $this->error = null;

        if ($syncResponses) {
            $this->responses = $quiz->responsesFor($this->participantId);
        }

        if ($this->finished) {
            $this->currentQuestion = null;
        } elseif ($this->teacherControlled || $syncCurrentQuestion) {
            $this->currentQuestion = $quiz->current_question;
        }
    }
};
?>

@php
    $questionCount = count($questions);
    $question = $currentQuestion !== null ? ($questions[$currentQuestion] ?? null) : null;
    $questionType = $question ? App\Enums\QuestionType::tryFrom((string) ($question['type'] ?? '')) : null;
    $canNavigate = ! $finished && ($isOwner || ! $teacherControlled);
@endphp

<div
    class="mx-auto flex w-full max-w-7xl flex-1 flex-col px-4 py-8 sm:px-6 sm:py-10 lg:px-8"
    x-data="quizSession(@js([
        'code' => $sessionFound ? $code : null,
        'isOwner' => $isOwner,
        'newOwnerToken' => $newOwnerToken,
    ]))"
>
    @if (! $sessionFound)
        <section class="flex flex-1 items-center justify-center py-8">
            <div class="w-full max-w-md rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
                <p class="text-xs font-black uppercase tracking-widest text-teal-700">Rejoindre une session</p>
                <flux:heading size="lg" class="mt-2 text-2xl font-bold">Entrez votre code</flux:heading>
                <flux:text class="mt-2 text-sm text-slate-500">Demandez le code à l’enseignant qui a démarré le quiz.</flux:text>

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
            <section class="mb-5 rounded-xl border border-teal-200 bg-teal-50 p-4">
                <p class="text-sm font-bold text-teal-900">Votre jeton propriétaire</p>
                <p class="mt-1 text-sm text-teal-800">Il est enregistré dans ce navigateur. Gardez-le pour récupérer vos droits depuis un autre appareil.</p>
                <code class="mt-3 block break-all rounded-lg bg-white p-3 font-mono text-sm text-slate-900">{{ $newOwnerToken }}</code>
            </section>
        @endif

        <div class="flex h-14 shrink-0 items-center justify-between gap-4 border-b border-slate-200">
            <div class="flex flex-wrap items-baseline gap-x-3 gap-y-1">
                @if ($finished)
                    <p class="text-xs font-black uppercase tracking-widest text-slate-500">Quiz terminé</p>
                @elseif ($question)
                    <p class="text-xs font-black uppercase tracking-widest text-teal-700">Question {{ $currentQuestion + 1 }}</p>
                    <p class="text-xs font-bold text-slate-400" aria-hidden="true">·</p>
                    <p class="text-xs font-bold text-slate-500">{{ $question['points'] ?? 1 }} pt</p>
                @endif
            </div>

            <div class="flex items-center gap-2">
                @unless ($isOwner)
                    <details class="relative">
                        <summary class="cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-white">
                            Propriétaire ?
                        </summary>
                        <form
                            x-on:submit.prevent="submitOwnerToken()"
                            class="absolute right-0 z-10 mt-2 w-72 space-y-3 rounded-lg border border-slate-200 bg-white p-4 shadow-lg"
                        >
                            <flux:input
                                label="Jeton propriétaire"
                                type="password"
                                x-model="tokenInput"
                                autocomplete="off"
                                required
                            />
                            @if ($error)
                                <p class="text-xs font-semibold text-rose-600">{{ $error }}</p>
                            @endif
                            <flux:button type="submit" variant="primary" class="w-full">Déverrouiller</flux:button>
                        </form>
                    </details>
                @endunless

                @if ($isOwner && ! $finished)
                    <button
                        type="button"
                        wire:click="finishQuiz"
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-bold text-rose-700 transition hover:bg-white hover:text-rose-900"
                    >
                        Terminer le quiz
                    </button>
                @endif

                @if ($canNavigate)
                    <button
                        type="button"
                        wire:click="previousQuestion"
                        @disabled($currentQuestion === null)
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-bold text-slate-600 transition hover:bg-white hover:text-slate-900 disabled:cursor-not-allowed disabled:opacity-30"
                    >
                        <span aria-hidden="true">←</span>
                        Précédent
                    </button>
                    <button
                        type="button"
                        wire:click="nextQuestion"
                        @disabled($questionCount === 0 || ($currentQuestion !== null && $currentQuestion === $questionCount - 1))
                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-bold text-teal-800 transition hover:bg-white hover:text-teal-950 disabled:cursor-not-allowed disabled:opacity-30"
                    >
                        Suivant
                        <span aria-hidden="true">→</span>
                    </button>
                @endif
            </div>
        </div>

        @if ($finished || $currentQuestion === null)
            <section class="grid flex-1 content-center gap-10 py-8 lg:grid-cols-[minmax(0,1.35fr)_minmax(20rem,0.65fr)] lg:gap-16">
                <div class="max-w-4xl">
                    @if ($finished)
                        <p class="inline-flex items-center gap-2 rounded-full bg-rose-50 px-3 py-1 text-xs font-black uppercase tracking-widest text-rose-700">
                            <flux:icon.check class="size-3.5" />
                            Quiz terminé
                        </p>
                    @else
                        <p class="text-xs font-black uppercase tracking-widest text-teal-700">Présentation du quiz</p>
                    @endif

                    <flux:heading size="xl" class="mt-5 text-4xl font-black leading-tight tracking-tight text-slate-900 sm:text-5xl lg:text-6xl">
                        {{ $title ?: 'Quiz sans titre' }}
                    </flux:heading>

                    @if (filled($description))
                        <flux:text class="mt-6 max-w-3xl text-lg leading-relaxed text-slate-600 sm:text-xl">
                            {{ $description }}
                        </flux:text>
                    @endif

                    @if ($finished)
                        <p class="mt-8 text-sm font-semibold text-slate-500">Vous ne pouvez plus répondre à ce quiz.</p>
                    @else
                        <div class="mt-8 inline-flex items-center gap-3 text-sm font-semibold text-slate-600">
                            <span class="flex size-9 items-center justify-center rounded-full bg-teal-50 text-teal-800" aria-hidden="true">
                                <flux:icon.list-bullet class="size-5" />
                            </span>
                            <span>{{ $questionCount }} {{ $questionCount === 1 ? 'question' : 'questions' }}</span>
                        </div>
                    @endif
                </div>

                <x-quiz-settings-summary
                    :duration="$settings['duration'] ?? null"
                    :attempts="$settings['attempts'] ?? 1"
                    :question-order="$settings['questionOrder'] ?? null"
                    :result-display="$settings['resultDisplay'] ?? null"
                    :teacher-control="$teacherControlled"
                />
            </section>
        @elseif ($question)
            <section class="flex flex-1 flex-col justify-start pt-8">
                <flux:heading size="lg" class="max-w-5xl text-3xl font-bold leading-tight text-slate-900 sm:text-4xl lg:text-5xl">
                    {{ $question['prompt'] ?: 'Question sans énoncé' }}
                </flux:heading>

                @if ($questionType?->hasChoices() && ! empty($question['answers']))
                    <div class="mt-8 max-w-4xl divide-y divide-slate-300">
                        @foreach ($question['answers'] as $answerIndex => $answer)
                            @php($selected = ($responses[$currentQuestion] ?? null) === $answerIndex)
                            <button
                                type="button"
                                wire:key="session-answer-{{ $currentQuestion }}-{{ $answerIndex }}"
                                wire:click="selectAnswer({{ $currentQuestion }}, {{ $answerIndex }})"
                                aria-pressed="{{ $selected ? 'true' : 'false' }}"
                                class="group flex w-full items-center gap-5 py-4 text-left transition hover:bg-white {{ $selected ? 'bg-teal-50' : '' }}"
                            >
                                <span class="ml-2 flex size-8 shrink-0 items-center justify-center rounded-full border text-sm font-bold {{ $selected ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 text-slate-500 group-hover:border-teal-600 group-hover:text-teal-700' }}">
                                    {{ chr(65 + $answerIndex) }}
                                </span>
                                <span class="text-base font-medium text-slate-700 group-hover:text-slate-900 sm:text-lg">{{ $answer['text'] }}</span>
                            </button>
                        @endforeach
                    </div>
                @elseif ($questionType === App\Enums\QuestionType::ShortAnswer)
                    <input
                        type="text"
                        wire:key="session-short-{{ $currentQuestion }}"
                        wire:model.blur="responses.{{ $currentQuestion }}"
                        aria-label="Votre réponse"
                        placeholder="Saisissez votre réponse..."
                        class="mt-8 w-full max-w-3xl border-0 border-b border-slate-300 bg-transparent px-0 py-4 text-lg text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-0"
                    >
                @else
                    <textarea
                        wire:key="session-open-{{ $currentQuestion }}"
                        wire:model.blur="responses.{{ $currentQuestion }}"
                        aria-label="Votre réponse"
                        rows="3"
                        placeholder="Écrivez votre réponse..."
                        class="mt-8 w-full max-w-3xl resize-y border-0 border-b border-slate-300 bg-transparent px-0 py-4 text-lg text-slate-900 placeholder:text-slate-400 focus:border-teal-600 focus:ring-0"
                    ></textarea>
                @endif
            </section>
        @endif

        @if ($canNavigate)
            <nav class="mt-auto border-t border-slate-200 pt-5" aria-label="Navigation des questions">
                <p class="mb-3 text-xs font-bold uppercase tracking-wider text-slate-500">Aller à</p>
                <div class="flex items-center gap-2 overflow-x-auto pb-2">
                    <button
                        type="button"
                        wire:click="showIntroduction"
                        aria-label="Introduction du quiz"
                        aria-current="{{ $currentQuestion === null ? 'step' : 'false' }}"
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg transition {{ $currentQuestion === null ? 'text-teal-800' : 'text-slate-400 hover:text-teal-700' }}"
                    >
                        <flux:icon.home class="size-5" />
                    </button>
                    @foreach ($questions as $index => $item)
                        <button
                            type="button"
                            wire:key="nav-question-{{ $index }}"
                            wire:click="selectQuestion({{ $index }})"
                            aria-label="Aller à la question {{ $index + 1 }}"
                            aria-current="{{ $currentQuestion === $index ? 'step' : 'false' }}"
                            class="size-9 shrink-0 rounded-lg text-sm font-bold transition {{ $currentQuestion === $index ? 'bg-teal-700 text-white' : 'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-teal-50 hover:text-teal-800' }}"
                        >
                            {{ $index + 1 }}
                        </button>
                    @endforeach
                </div>
            </nav>
        @endif
    @endif
</div>
