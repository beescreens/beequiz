<?php

use App\Services\QuizSessionStore;
use Livewire\Component;

new class extends Component
{
    public array $questions = [
    
    ];
    
    public int $selectedQuestion = 0;
    
    // Initialize component with recieved parameters
    public function mount()
    {
        if (session()->has('current_quiz_questions')) {
            $this->questions = session()->pull('current_quiz_questions');
        }
    }
    
    public function selectQuestion(int $index): void
    {
        if (array_key_exists($index, $this->questions)) {
            $this->selectedQuestion = $index;
        }
    }
    
    public function changeQuestionType(string $type): void
    {
        $allowedTypes = ['Choix multiple', 'Question ouverte', 'Vrai ou faux', 'Réponse courte'];
        if (! in_array($type, $allowedTypes, true) || ! isset($this->questions[$this->selectedQuestion])) return;
        
        $this->questions[$this->selectedQuestion]['type'] = $type;
        $this->questions[$this->selectedQuestion]['answers'] = match ($type) {
            'Choix multiple' => [['text' => '', 'correct' => true], ['text' => '', 'correct' => false]],
            'Vrai ou faux' => [['text' => 'Vrai', 'correct' => true], ['text' => 'Faux', 'correct' => false]],
            default => [],
        };
    }
    
    public function addQuestion(string $type): void
    {
        $allowedTypes = ['Choix multiple', 'Question ouverte', 'Vrai ou faux', 'Réponse courte'];
        if (! in_array($type, $allowedTypes, true)) return;
        
        $answers = $type === 'Vrai ou faux'
        ? [['text' => 'Vrai', 'correct' => true], ['text' => 'Faux', 'correct' => false]]
        : ($type === 'Choix multiple' ? [['text' => '', 'correct' => true], ['text' => '', 'correct' => false]] : []);
        
        $this->questions[] = ['type' => $type, 'prompt' => '', 'points' => 1, 'answers' => $answers];
        $this->selectedQuestion = array_key_last($this->questions);
    }
    
    public function markCorrect(int $answerIndex): void
    {
        if (! isset($this->questions[$this->selectedQuestion]['answers'][$answerIndex])) return;
        
        foreach ($this->questions[$this->selectedQuestion]['answers'] as $index => $answer) {
            $this->questions[$this->selectedQuestion]['answers'][$index]['correct'] = $index === $answerIndex;
        }
    }
    
    public function addAnswer(): void
    {
        if (($this->questions[$this->selectedQuestion]['type'] ?? null) !== 'Choix multiple') return;
        $this->questions[$this->selectedQuestion]['answers'][] = ['text' => '', 'correct' => false];
    }
    
    public function removeQuestion(): void
    {
        if (count($this->questions) < 2) return;
        unset($this->questions[$this->selectedQuestion]);
        $this->questions = array_values($this->questions);
        $this->selectedQuestion = min($this->selectedQuestion, count($this->questions) - 1);
    }
    
    public function startQuiz(): void
    {
        if ($this->questions === []) {
            $this->addError('questions', 'Ajoutez au moins une question avant de démarrer.');
            return;
        }

        $quiz = session()->get('current_quiz', []);

        $created = app(QuizSessionStore::class)->create($quiz, $this->questions);
        $session = $created['session'];

        session()->put('quiz_session_owner_'.$session->code, true);
        session()->flash('new_quiz_owner', [
            'code' => $session->code,
            'token' => $created['ownerToken'],
        ]);

        session()->forget(['current_quiz', 'current_quiz_questions']);

        $this->redirectRoute('quiz.session', ['code' => $session->code]);
    }
};
?>

<div class="min-h-[calc(100vh-4rem)] bg-slate-100">
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <flux:text class="text-xs font-bold uppercase tracking-[0.18em] text-teal-700">Étape finale</flux:text>
                <flux:heading size="xl" class="mt-2 text-3xl font-bold text-slate-900">Créer les questions</flux:heading>
                <flux:text class="mt-2 text-sm text-slate-500">Définissez le format et les réponses attendues.</flux:text>
            </div>
            <flux:badge color="teal" size="lg">{{ count($questions) }} questions · {{ collect($questions)->sum('points') }} points</flux:badge>
        </div>
        
        <div class="mt-7 grid min-w-0 grid-cols-1 items-start gap-5 lg:grid-cols-[17rem_minmax(0,1fr)]">
            <aside class="min-w-0 rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
                <div class="mt-3 divide-y divide-slate-100">
                    @foreach ($questions as $index => $question)
                    <button type="button" wire:click="selectQuestion({{ $index }})" class="flex w-full items-start gap-3 p-3 text-left transition {{ $selectedQuestion === $index ? 'bg-teal-50' : 'hover:bg-slate-50' }}">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-teal-50 text-xs font-bold text-teal-800">{{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-xs font-semibold text-slate-800">{{ $question['prompt'] ?: 'Nouvelle question' }}</span>
                            <span class="mt-1 block text-[10px] text-slate-500">{{ $question['type'] }} · {{ $question['points'] }} pt</span>
                        </span>
                    </button>
                    @endforeach
                </div>
                
                <div class="mt-5 border-t border-slate-100 pt-4">
                    <flux:text class="mb-2 text-[10px] font-bold uppercase tracking-wider text-slate-500">Ajouter un format</flux:text>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['Choix multiple', 'Question ouverte', 'Vrai ou faux', 'Réponse courte'] as $type)
                        <button type="button" wire:click="addQuestion('{{ $type }}')" class="rounded-lg border border-slate-200 px-2 py-2 text-left text-[11px] font-medium text-slate-600 transition hover:border-teal-300 hover:bg-teal-50">
                            <span class="mr-1 text-teal-700">+</span>{{ $type }}
                        </button>
                        @endforeach
                    </div>
                </div>
            </aside>
            
            @if(isset($questions[$selectedQuestion]))
            @php($question = $questions[$selectedQuestion])
            <section class="min-w-0 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <flux:text class="text-[10px] font-bold uppercase tracking-widest text-teal-700">Question {{ str_pad((string) ($selectedQuestion + 1), 2, '0', STR_PAD_LEFT) }}</flux:text>
                        <flux:heading size="lg" class="mt-1 font-semibold">Configurer la question</flux:heading>
                    </div>
                    <div class="flex items-center gap-3">
                        <flux:input label="Points*" type="number" min="1" wire:model="questions.{{ $selectedQuestion }}.points" class="w-24" />
                        <flux:button type="button" variant="ghost" icon="trash" aria-label="Supprimer la question" wire:click="removeQuestion" />
                    </div>
                </div>
                
                <div class="mt-5 space-y-5">
                    <flux:select label="Format de la question" wire:change="changeQuestionType($event.target.value)">
                    <option @selected($question['type'] === 'Choix multiple')>Choix multiple</option>
                    <option @selected($question['type'] === 'Question ouverte')>Question ouverte</option>
                    <option @selected($question['type'] === 'Vrai ou faux')>Vrai ou faux</option>
                    <option @selected($question['type'] === 'Réponse courte')>Réponse courte</option>
                </flux:select>
                
                <flux:textarea label="Énoncé" rows="3" wire:model="questions.{{ $selectedQuestion }}.prompt" placeholder="Écrivez votre question..." />
                
                <div class="rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4">
                    <flux:input label="Image de la question (facultative)" type="file" />
                </div>
                
                @if (in_array($question['type'], ['Choix multiple', 'Vrai ou faux'], true))
                <div>
                    <div class="mb-3 flex items-center justify-between">
                        <flux:heading size="sm" class="font-semibold">Réponses proposées</flux:heading>
                        <flux:text class="text-xs text-slate-500">Sélectionnez la bonne réponse.</flux:text>
                    </div>
                    <div class="space-y-2">
                        @foreach ($question['answers'] as $answerIndex => $answer)
                        <div class="flex items-center gap-3">
                            <button type="button" wire:click="markCorrect({{ $answerIndex }})" aria-label="Marquer comme bonne réponse" class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border {{ $answer['correct'] ? 'border-teal-700 bg-teal-700 text-white' : 'border-slate-300 bg-white' }}">
                                @if ($answer['correct']) ✓ @endif
                            </button>
                            <flux:input wire:model="questions.{{ $selectedQuestion }}.answers.{{ $answerIndex }}.text" placeholder="Saisir une réponse" />
                        </div>
                        @endforeach
                    </div>
                    @if ($question['type'] === 'Choix multiple')
                    <flux:button type="button" variant="ghost" size="sm" class="mt-2" wire:click="addAnswer">+ Ajouter une réponse</flux:button>
                    @endif
                </div>
                @else
                <div class="rounded-lg bg-slate-50 p-4">
                    <flux:text class="text-sm text-slate-600">La réponse sera saisie par la personne qui répond au quiz.</flux:text>
                </div>
                @endif
            </div>
        </section>
        @endif
    </div>
    
    <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <flux:button href="{{ route('quiz.create') }}" variant="ghost">← Configuration 1/2</flux:button>
        @error('questions')
            <p class="text-sm font-semibold text-rose-600">{{ $message }}</p>
        @enderror
        <flux:button type="button" variant="primary" wire:click="startQuiz">Démarrer<span aria-hidden="true">→</span></flux:button>
    </div>
</section>
</div>
