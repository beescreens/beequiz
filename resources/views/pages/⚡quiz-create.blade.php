<?php

use Livewire\Component;

new class extends Component
{
    public string $title = '';
    public string $description = '';
    public bool $teacherControl = true;
    public string $duration = 'no_limit';
    public int $attempts = 1;
    public string $questionOrder = 'defined';
    public string $resultDisplay = 'after_each';

    // Initialize component with recieved parameters
    public function mount()
    {
        if (session()->has('imported_quiz')) {
            $data = session()->pull('imported_quiz');
            
            $this->title = $data['title'] ?? $this->title;
            $this->description = $data['description'] ?? $this->description;
            
            if(isset($data['settings']['duration'])) $this->duration = (string) $data['settings']['duration'];
            if(isset($data['settings']['attempts'])) $this->attempts = (int) $data['settings']['attempts'];
            if(isset($data['settings']['questionOrder'])) $this->questionOrder = (string) $data['settings']['questionOrder'];
            if(isset($data['settings']['resultDisplay'])) $this->resultDisplay = (string) $data['settings']['resultDisplay'];
            if(isset($data['settings']['teacherControl'])) $this->teacherControl = filter_var($data['settings']['teacherControl'], FILTER_VALIDATE_BOOLEAN);
            
            if (!empty($data['questions'])) {
                session()->put('current_quiz_questions', $data['questions']);
            }
        }
    }

    public function nextStep(): void
    {
        session()->put('current_quiz', [
            'title' => trim($this->title) ?: 'Quiz sans titre',
            'description' => $this->description,
            'settings' => [
                'teacherControl' => $this->teacherControl,
                'duration' => $this->duration,
                'attempts' => $this->attempts,
                'questionOrder' => $this->questionOrder,
                'resultDisplay' => $this->resultDisplay,
            ],
        ]);

        $this->redirectRoute('quiz.create.questions');
    }
};
?>

<div class="min-h-[calc(100vh-4rem)] bg-slate-100">
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        
        <!-- Message de succès d'importation -->
        @if (session()->has('success'))
            <flux:callout color="green" icon="check-circle" class="mb-6">
                {{ session('success') }}
            </flux:callout>
        @endif

        <div>
            <flux:text class="text-xs font-bold uppercase tracking-[0.18em] text-teal-700">Étape 1 sur 2</flux:text>
            <flux:heading size="xl" class="mt-2 text-3xl font-bold text-slate-900">Configurer le quiz</flux:heading>
            <flux:text class="mt-2 text-sm text-slate-500">Configurer les contrôles avant d’ouvrir la session.</flux:text>
        </div>

        <div class="mt-6 grid gap-5 lg:grid-cols-[minmax(0,1fr)_20rem]">
            <section class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div>
                    <div class="mb-4 flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-teal-50 text-xs font-bold text-teal-800">01</span>
                        <flux:heading size="lg" class="font-semibold">Informations générales</flux:heading>
                    </div>
                    <div class="space-y-4">
                        <flux:input label="Titre du quiz" wire:model="title" placeholder="Ex. Algorithmique & complexité" />
                        <flux:textarea label="Description" wire:model="description" rows="3" placeholder="Présentez brièvement le quiz et ses objectifs." />
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-6">
                    <div class="mb-4 flex items-start gap-3">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-teal-50 text-xs font-bold text-teal-800">02</span>
                        <flux:heading size="lg" class="font-semibold">Déroulement</flux:heading>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select label="Durée par question" wire:model.live="duration">
                            <option value="no_limit">Sans limite</option>
                            <option value="60">1 minute</option>
                            <option value="120">2 minutes</option>
                            <option value="300">5 minutes</option>
                        </flux:select>
                        <flux:input label="Nombre de tentatives*" type="number" min="1" max="10" wire:model.live="attempts" />
                        <flux:select label="Ordre des questions" wire:model.live="questionOrder">
                            <option value="defined">Ordre défini</option>
                            <option value="random">Aléatoire</option>
                        </flux:select>
                        <flux:select label="Affichage du résultat" wire:model.live="resultDisplay">
                            <option value="after_each">Après chaque question</option>
                            <option value="at_end">À la fin du quiz</option>
                            <option value="hidden">Ne pas afficher</option>
                        </flux:select>
                    </div>
                </div>
            </section>

            <div class="space-y-4">
                <aside class="h-fit rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                    <flux:heading size="lg" class="font-semibold">Contrôle & feedback</flux:heading>
                    <flux:text class="mt-1 border-b border-slate-100 pb-4 text-xs text-slate-500">Modifiables pendant la session.</flux:text>
                    <div class="divide-y divide-slate-100">
                        <div class="flex items-center justify-between gap-4 py-4">
                            <div>
                                <flux:text class="text-sm font-semibold text-slate-800">Contrôle enseignant</flux:text>
                                <flux:text class="mt-1 text-xs text-slate-500">Vous décidez quand passer à la suite.</flux:text>
                            </div>
                            <flux:switch wire:model="teacherControl" />
                        </div>
                    </div>
                    
                    @php
                        $durationLabels = ['no_limit' => 'Sans limite', '60' => '1 minute', '120' => '2 minutes', '300' => '5 minutes'];
                        $orderLabels = ['defined' => 'Ordre défini', 'random' => 'Aléatoire'];
                        $resultLabels = ['after_each' => 'Après chaque question', 'at_end' => 'À la fin du quiz', 'hidden' => 'Ne pas afficher'];
                    @endphp

                    <!-- Résumé des options choisies  -->
                    <div class="mt-5 rounded-lg bg-teal-50 p-4">
                        <flux:text class="text-[10px] font-bold uppercase tracking-widest text-teal-700">Résumé de la configuration</flux:text>
                        <dl class="mt-3 divide-y divide-teal-100">
                            <div class="flex items-center justify-between gap-3 py-2">
                                <dt class="text-xs text-teal-800">Durée par question</dt>
                                <dd class="text-right text-xs font-semibold text-teal-950">{{ $durationLabels[$duration] ?? 'Sans limite' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 py-2">
                                <dt class="text-xs text-teal-800">Tentatives</dt>
                                <dd class="text-right text-xs font-semibold text-teal-950">{{ $attempts }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 py-2">
                                <dt class="text-xs text-teal-800">Ordre des questions</dt>
                                <dd class="text-right text-xs font-semibold text-teal-950">{{ $orderLabels[$questionOrder] ?? 'Ordre défini' }}</dd>
                            </div>
                            <div class="flex items-center justify-between gap-3 py-2">
                                <dt class="text-xs text-teal-800">Résultats</dt>
                                <dd class="text-right text-xs font-semibold text-teal-950">{{ $resultLabels[$resultDisplay] ?? 'Après chaque question' }}</dd>
                            </div>
                        </dl>
                    </div>
                </aside>
                <div>
                    <flux:button href="{{ route('quiz.import') }}" variant="outline" icon="arrow-down-tray" class="w-full">Importer un quiz</flux:button>
                </div>
            </div>
        </div>

        <div class="mt-6 flex justify-end">
            <flux:button variant="primary" wire:click="nextStep">Suivant 2/2 <span aria-hidden="true">→</span></flux:button>
        </div>
    </section>
</div>
