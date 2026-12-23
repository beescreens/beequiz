<?php

use App\Enums\QuestionType;
use App\Models\Quiz;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public array $questions = [];

    public int $selectedQuestion = 0;

    public function mount(): void
    {
        $quiz = session()->get('current_quiz', []);

        if (! empty($quiz['questions']) && is_array($quiz['questions'])) {
            $this->questions = array_values($quiz['questions']);
        }
    }

    #[Computed]
    public function totalPoints(): int
    {
        return array_sum(array_map(
            static fn (array $question): int => max(0, (int) ($question['points'] ?? 0)),
            $this->questions,
        ));
    }

    public function selectQuestion(int $index): void
    {
        if (array_key_exists($index, $this->questions)) {
            $this->selectedQuestion = $index;
        }
    }

    public function changeQuestionType(string $type): void
    {
        $questionType = QuestionType::tryFrom($type);

        if (! $questionType || ! isset($this->questions[$this->selectedQuestion])) {
            return;
        }

        $this->questions[$this->selectedQuestion]['type'] = $questionType->value;
        $this->questions[$this->selectedQuestion]['answers'] = $questionType->defaultAnswers();
    }

    public function addQuestion(string $type): void
    {
        $questionType = QuestionType::tryFrom($type);

        if (! $questionType) {
            return;
        }

        $this->questions[] = [
            'type' => $questionType->value,
            'prompt' => '',
            'points' => 1,
            'answers' => $questionType->defaultAnswers(),
        ];

        $this->selectedQuestion = array_key_last($this->questions);
    }

    public function markCorrect(int $answerIndex): void
    {
        if (! isset($this->questions[$this->selectedQuestion]['answers'][$answerIndex])) {
            return;
        }

        foreach ($this->questions[$this->selectedQuestion]['answers'] as $index => $answer) {
            $this->questions[$this->selectedQuestion]['answers'][$index]['correct'] = $index === $answerIndex;
        }
    }

    public function addAnswer(): void
    {
        if (($this->questions[$this->selectedQuestion]['type'] ?? null) !== QuestionType::MultipleChoice->value) {
            return;
        }

        $this->questions[$this->selectedQuestion]['answers'][] = ['text' => '', 'correct' => false];
    }

    public function removeAnswer(int $answerIndex): void
    {
        if (($this->questions[$this->selectedQuestion]['type'] ?? null) !== QuestionType::MultipleChoice->value) {
            return;
        }

        $answers = $this->questions[$this->selectedQuestion]['answers'] ?? [];

        if (count($answers) <= 2 || ! isset($answers[$answerIndex])) {
            return;
        }

        $wasCorrect = (bool) ($answers[$answerIndex]['correct'] ?? false);
        unset($answers[$answerIndex]);
        $answers = array_values($answers);

        if ($wasCorrect && ! in_array(true, array_column($answers, 'correct'), true)) {
            $answers[0]['correct'] = true;
        }

        $this->questions[$this->selectedQuestion]['answers'] = $answers;
    }

    public function removeQuestion(): void
    {
        if (count($this->questions) < 2) {
            return;
        }

        unset($this->questions[$this->selectedQuestion]);
        $this->questions = array_values($this->questions);
        $this->selectedQuestion = min($this->selectedQuestion, count($this->questions) - 1);
    }

    public function previousStep(): void
    {
        $quiz = session()->get('current_quiz', []);
        $quiz['questions'] = $this->questions;
        session()->put('current_quiz', $quiz);

        $this->redirectRoute('quiz.create');
    }

    public function startQuiz(): void
    {
        $this->resetErrorBag();

        if ($this->questions === []) {
            $this->addError('questions', 'Ajoutez au moins une question avant de démarrer.');

            return;
        }

        $this->validate(
            [
                'questions' => ['required', 'array', 'min:1'],
                'questions.*.type' => ['required', Rule::enum(QuestionType::class)],
                'questions.*.prompt' => ['required', 'string', 'max:2000'],
                'questions.*.points' => ['required', 'integer', 'min:1', 'max:100'],
            ],
            [
                'questions.*.prompt.required' => 'Chaque question doit contenir un énoncé.',
                'questions.*.points.min' => 'Chaque question doit valoir au moins 1 point.',
            ],
        );

        foreach ($this->questions as $index => $question) {
            $type = QuestionType::from($question['type']);

            if (! $type->hasChoices()) {
                continue;
            }

            $answers = $question['answers'] ?? [];

            if (count($answers) < 2) {
                $this->selectedQuestion = $index;
                $this->addError('questions', 'La question '.($index + 1).' doit contenir au moins deux réponses.');

                return;
            }

            foreach ($answers as $answer) {
                if (trim((string) ($answer['text'] ?? '')) === '') {
                    $this->selectedQuestion = $index;
                    $this->addError('questions', 'Toutes les réponses de la question '.($index + 1).' doivent être renseignées.');

                    return;
                }
            }

            if (! in_array(true, array_column($answers, 'correct'), true)) {
                $this->selectedQuestion = $index;
                $this->addError('questions', 'Sélectionnez une bonne réponse pour la question '.($index + 1).'.');

                return;
            }
        }

        $quizData = session()->get('current_quiz', []);
        $quizData['questions'] = array_map(
            static fn (array $question): array => [
                'type' => $question['type'],
                'prompt' => trim((string) $question['prompt']),
                'points' => (int) $question['points'],
                'answers' => array_map(
                    static fn (array $answer): array => [
                        'text' => trim((string) ($answer['text'] ?? '')),
                        'correct' => (bool) ($answer['correct'] ?? false),
                    ],
                    $question['answers'] ?? [],
                ),
            ],
            $this->questions,
        );

        $created = Quiz::start($quizData);
        $quiz = $created['quiz'];

        session()->put("quiz_owner.{$quiz->code}", true);
        session()->flash('new_quiz_owner', [
            'code' => $quiz->code,
            'token' => $created['ownerToken'],
        ]);
        session()->forget('current_quiz');

        $this->redirectRoute('quiz.session', ['code' => $quiz->code]);
    }

    public function render(): View
    {
        return $this->view()->title('Créer les questions');
    }
};
?>

@php
    $questionCount = count($questions);
    $question = $questions[$selectedQuestion] ?? null;
    $selectedType = $question ? App\Enums\QuestionType::tryFrom((string) ($question['type'] ?? '')) : null;
@endphp

<section class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:text class="text-xs font-bold uppercase tracking-widest text-teal-700">Étape finale</flux:text>
            <flux:heading size="xl" class="mt-2 text-3xl font-bold text-slate-900">Créer les questions</flux:heading>
            <flux:text class="mt-2 text-sm text-slate-500">Définissez le format et les réponses attendues.</flux:text>
        </div>

        <flux:badge color="teal" size="lg">
            {{ $questionCount }} {{ $questionCount === 1 ? 'question' : 'questions' }} · {{ $this->totalPoints }} {{ $this->totalPoints === 1 ? 'point' : 'points' }}
        </flux:badge>
    </div>

    <div class="mt-7 grid grid-cols-1 items-start gap-5 lg:grid-cols-[17rem_minmax(0,1fr)]">
        <aside class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            @if ($questionCount > 0)
                <div class="divide-y divide-slate-100">
                    @foreach ($questions as $index => $item)
                        @php($itemType = App\Enums\QuestionType::tryFrom((string) ($item['type'] ?? '')))
                        <button
                            type="button"
                            wire:key="question-item-{{ $index }}"
                            wire:click="selectQuestion({{ $index }})"
                            class="flex w-full items-start gap-3 p-3 text-left transition {{ $selectedQuestion === $index ? 'bg-teal-50' : 'hover:bg-slate-50' }}"
                        >
                            <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-teal-50 text-xs font-bold text-teal-800">
                                {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block truncate text-xs font-semibold text-slate-800">{{ $item['prompt'] ?: 'Nouvelle question' }}</span>
                                <span class="mt-1 block text-[10px] text-slate-500">{{ $itemType?->label() ?? $item['type'] }} · {{ $item['points'] }} pt</span>
                            </span>
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="{{ $questionCount > 0 ? 'mt-5 border-t border-slate-100 pt-4' : '' }}">
                <flux:text class="mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Ajouter un format</flux:text>
                <div class="grid grid-cols-2 gap-2">
                    @foreach (App\Enums\QuestionType::cases() as $type)
                        <button
                            type="button"
                            wire:key="add-type-{{ $type->value }}"
                            wire:click="addQuestion('{{ $type->value }}')"
                            class="rounded-lg border border-slate-200 px-2 py-2 text-left text-[11px] font-medium text-slate-600 transition hover:border-teal-300 hover:bg-teal-50"
                        >
                            <span class="mr-1 text-teal-700">+</span>{{ $type->label() }}
                        </button>
                    @endforeach
                </div>
            </div>
        </aside>

        @if ($question)
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <flux:text class="text-[10px] font-bold uppercase tracking-widest text-teal-700">
                            Question {{ str_pad((string) ($selectedQuestion + 1), 2, '0', STR_PAD_LEFT) }}
                        </flux:text>
                        <flux:heading size="lg" class="mt-1 font-semibold">Configurer la question</flux:heading>
                    </div>
                    <div class="flex items-center gap-3">
                        <flux:input label="Points" type="number" min="1" max="100" wire:model="questions.{{ $selectedQuestion }}.points" class="w-24" />
                        <flux:button
                            type="button"
                            variant="ghost"
                            icon="trash"
                            aria-label="Supprimer la question"
                            wire:click="removeQuestion"
                            :disabled="$questionCount < 2"
                        />
                    </div>
                </div>

                <div class="mt-5 space-y-5">
                    <flux:select
                        wire:key="type-select-{{ $selectedQuestion }}"
                        label="Format de la question"
                        wire:change="changeQuestionType($event.target.value)"
                    >
                        @foreach (App\Enums\QuestionType::cases() as $type)
                            <option value="{{ $type->value }}" @selected($question['type'] === $type->value)>
                                {{ $type->label() }}
                            </option>
                        @endforeach
                    </flux:select>

                    <flux:textarea
                        label="Énoncé"
                        rows="3"
                        wire:model="questions.{{ $selectedQuestion }}.prompt"
                        placeholder="Écrivez votre question..."
                    />

                    @if ($selectedType?->hasChoices())
                        <div>
                            <div class="mb-3 flex items-center justify-between">
                                <flux:heading size="sm" class="font-semibold">Réponses proposées</flux:heading>
                                <flux:text class="text-xs text-slate-500">Sélectionnez la bonne réponse.</flux:text>
                            </div>
                            <div class="space-y-2">
                                @foreach ($question['answers'] as $answerIndex => $answer)
                                    <div wire:key="answer-{{ $selectedQuestion }}-{{ $answerIndex }}" class="flex items-center gap-3">
                                        <button
                                            type="button"
                                            wire:click="markCorrect({{ $answerIndex }})"
                                            aria-label="Marquer comme bonne réponse"
                                            class="flex size-6 shrink-0 items-center justify-center rounded-full border {{ $answer['correct'] ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white' }}"
                                        >
                                            @if ($answer['correct'])
                                                ✓
                                            @endif
                                        </button>

                                        <div class="flex-1">
                                            <flux:input
                                                wire:model="questions.{{ $selectedQuestion }}.answers.{{ $answerIndex }}.text"
                                                placeholder="Saisir une réponse"
                                            />
                                        </div>

                                        @if ($selectedType === App\Enums\QuestionType::MultipleChoice && count($question['answers']) > 2)
                                            <flux:button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                icon="x-mark"
                                                aria-label="Supprimer cette réponse"
                                                wire:click="removeAnswer({{ $answerIndex }})"
                                            />
                                        @endif
                                    </div>
                                @endforeach
                            </div>

                            @if ($selectedType === App\Enums\QuestionType::MultipleChoice)
                                <flux:button type="button" variant="ghost" size="sm" class="mt-2" wire:click="addAnswer">
                                    + Ajouter une réponse
                                </flux:button>
                            @endif
                        </div>
                    @else
                        <div class="rounded-lg bg-slate-50 p-4">
                            <flux:text class="text-sm text-slate-600">La réponse sera saisie par la personne qui répond au quiz.</flux:text>
                        </div>
                    @endif
                </div>
            </section>
        @else
            <section class="flex min-h-72 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm">
                <flux:heading size="lg" class="font-semibold">Aucune question pour le moment</flux:heading>
                <flux:text class="mt-2 max-w-md text-sm text-slate-500">
                    Choisissez un format dans le panneau de gauche pour ajouter votre première question.
                </flux:text>
            </section>
        @endif
    </div>

    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <flux:button type="button" variant="ghost" wire:click="previousStep">← Configuration 1/2</flux:button>

        @if ($errors->any())
            <p class="text-sm font-semibold text-rose-600">{{ $errors->first() }}</p>
        @endif

        <flux:button type="button" variant="primary" wire:click="startQuiz">
            Démarrer <span aria-hidden="true">→</span>
        </flux:button>
    </div>
</section>
