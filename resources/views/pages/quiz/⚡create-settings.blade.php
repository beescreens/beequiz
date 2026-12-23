<?php

use App\Enums\QuestionDuration;
use App\Enums\QuestionOrder;
use App\Enums\ResultDisplay;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

new class extends Component
{
    public string $title = '';

    public string $description = '';

    public bool $teacherControl = true;

    public string $duration = QuestionDuration::NoLimit->value;

    public int|string $attempts = 1;

    public string $questionOrder = QuestionOrder::Defined->value;

    public string $resultDisplay = ResultDisplay::AfterEach->value;

    public function mount(): void
    {
        $data = session()->get('current_quiz');

        if (! is_array($data)) {
            return;
        }

        $this->title = (string) ($data['title'] ?? '');
        $this->description = (string) ($data['description'] ?? '');

        $settings = is_array($data['settings'] ?? null) ? $data['settings'] : [];

        if (isset($settings['duration']) && QuestionDuration::tryFrom((string) $settings['duration'])) {
            $this->duration = (string) $settings['duration'];
        }

        if (isset($settings['attempts']) && is_numeric($settings['attempts'])) {
            $this->attempts = max(1, min(10, (int) $settings['attempts']));
        }

        if (isset($settings['questionOrder']) && QuestionOrder::tryFrom((string) $settings['questionOrder'])) {
            $this->questionOrder = (string) $settings['questionOrder'];
        }

        if (isset($settings['resultDisplay']) && ResultDisplay::tryFrom((string) $settings['resultDisplay'])) {
            $this->resultDisplay = (string) $settings['resultDisplay'];
        }

        if (array_key_exists('teacherControl', $settings)) {
            $this->teacherControl = filter_var($settings['teacherControl'], FILTER_VALIDATE_BOOLEAN);
        }
    }

    public function nextStep(): void
    {
        $validated = $this->validate([
            'title' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'teacherControl' => ['boolean'],
            'duration' => ['required', Rule::enum(QuestionDuration::class)],
            'attempts' => ['required', 'integer', 'min:1', 'max:10'],
            'questionOrder' => ['required', Rule::enum(QuestionOrder::class)],
            'resultDisplay' => ['required', Rule::enum(ResultDisplay::class)],
        ]);

        $quiz = session()->get('current_quiz', []);
        $existingSettings = is_array($quiz['settings'] ?? null) ? $quiz['settings'] : [];

        session()->put('current_quiz', [
            ...$quiz,
            'title' => trim((string) $validated['title']) ?: 'Quiz sans titre',
            'description' => trim((string) $validated['description']),
            'settings' => [
                ...$existingSettings,
                'teacherControl' => (bool) $validated['teacherControl'],
                'duration' => $validated['duration'],
                'attempts' => (int) $validated['attempts'],
                'questionOrder' => $validated['questionOrder'],
                'resultDisplay' => $validated['resultDisplay'],
            ],
        ]);

        $this->redirectRoute('quiz.create.questions');
    }

    public function render(): View
    {
        return $this->view()->title('Configurer le quiz');
    }
};
?>

<section class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    @session('success')
        <flux:callout color="green" icon="check-circle" class="mb-6">
            {{ $value }}
        </flux:callout>
    @endsession

    <div>
        <flux:text class="text-xs font-bold uppercase tracking-widest text-teal-700">Étape 1 sur 2</flux:text>
        <flux:heading size="xl" class="mt-2 text-3xl font-bold text-slate-900">Configurer le quiz</flux:heading>
        <flux:text class="mt-2 text-sm text-slate-500">Configurez les paramètres avant d’ouvrir le quiz.</flux:text>
    </div>

    <div class="mt-6 grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
        <section class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <div>
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-teal-50 text-xs font-bold text-teal-800">01</span>
                    <flux:heading size="lg" class="font-semibold">Informations générales</flux:heading>
                </div>
                <div class="space-y-4">
                    <flux:input label="Titre du quiz" wire:model="title" placeholder="Ex. Algorithmique & complexité" />
                    <flux:textarea label="Description" wire:model="description" rows="3" placeholder="Présentez brièvement le quiz et ses objectifs." />
                </div>
            </div>

            <div class="border-t border-slate-100 pt-6">
                <div class="mb-4 flex items-center gap-3">
                    <span class="flex size-7 shrink-0 items-center justify-center rounded-md bg-teal-50 text-xs font-bold text-teal-800">02</span>
                    <flux:heading size="lg" class="font-semibold">Déroulement</flux:heading>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:select label="Durée par question" wire:model.live="duration">
                        @foreach (App\Enums\QuestionDuration::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>

                    <flux:input label="Nombre de tentatives" type="number" min="1" max="10" wire:model.live="attempts" />

                    <flux:select label="Ordre des questions" wire:model.live="questionOrder">
                        @foreach (App\Enums\QuestionOrder::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>

                    <flux:select label="Affichage du résultat" wire:model.live="resultDisplay">
                        @foreach (App\Enums\ResultDisplay::options() as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </flux:select>
                </div>
            </div>
        </section>

        <div class="space-y-4">
            <aside class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <flux:heading size="lg" class="font-semibold">Contrôle & feedback</flux:heading>
                <flux:text class="mt-1 border-b border-slate-100 pb-4 text-xs text-slate-500">Modifiables pendant le quiz.</flux:text>

                <div class="flex items-center justify-between gap-4 py-4">
                    <div>
                        <flux:text class="text-sm font-semibold text-slate-800">Contrôle enseignant</flux:text>
                        <flux:text class="mt-1 text-xs text-slate-500">Vous décidez quand passer à la suite.</flux:text>
                    </div>
                    <flux:switch wire:model="teacherControl" />
                </div>

                <x-quiz-settings-summary
                    variant="compact"
                    :duration="$duration"
                    :attempts="$attempts"
                    :question-order="$questionOrder"
                    :result-display="$resultDisplay"
                />
            </aside>

            <flux:button href="{{ route('quiz.import') }}" variant="outline" icon="arrow-down-tray" class="w-full">
                Importer un quiz
            </flux:button>
        </div>
    </div>

    <div class="mt-6 flex justify-end">
        <flux:button variant="primary" wire:click="nextStep">
            Suivant 2/2 <span aria-hidden="true">→</span>
        </flux:button>
    </div>
</section>
