<?php

use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public $file;
    public array $parsedQuestions = [];
    public string $quizTitle = '';
    public string $quizDescription = '';
    public array $quizSettings = [];

    public function updatedFile()
    {
        $this->validate(['file' => 'required|file|mimes:md,markdown,txt|max:2048']);
        
        $content = file_get_contents($this->file->getRealPath());
        
        // Extraction des params (standard YAML front-matter)
        if (preg_match('/^---\s*\n(.*?)\n---\s*\n/s', $content, $matches)) {
            $yamlLines = explode("\n", trim($matches[1]));
            foreach ($yamlLines as $line) {
                if (str_contains($line, ':')) {
                    [$key, $value] = explode(':', $line, 2);
                    $this->quizSettings[trim($key)] = trim($value);
                }
            }
            // On retire les métadonnées du contenu pour ne garder que les questions
            $content = preg_replace('/^---\s*\n.*?\n---\s*\n/s', '', $content);
        }
        
        $this->quizTitle = $this->quizSettings['title'] ?? 'Quiz importé';
        $this->quizDescription = $this->quizSettings['description'] ?? '';

        // Extraction des questions
        $this->parsedQuestions = [];
        $blocks = preg_split('/^## /m', $content);
        array_shift($blocks); 
        
        foreach ($blocks as $block) {
            $lines = explode("\n", trim($block));
            $prompt = array_shift($lines);
            $answers = [];
            $correctCount = 0;
            $incorrectCount = 0;
            
            foreach ($lines as $line) {
                if (preg_match('/^- \[(x| )\]\s*(.*)$/i', trim($line), $m)) {
                    $isCorrect = strtolower($m[1]) === 'x';
                    $answers[] = ['text' => trim($m[2]), 'correct' => $isCorrect];
                    if ($isCorrect) $correctCount++; else $incorrectCount++;
                }
            }
            
            // Détection intelligente du type de question
            $type = 'Question ouverte';
            if ($correctCount > 0 || $incorrectCount > 0) {
                $texts = array_map('strtolower', array_column($answers, 'text'));
                if ($correctCount === 1 && $incorrectCount === 0) {
                    $type = 'Réponse courte';
                } elseif ($correctCount === 1 && $incorrectCount === 1 && in_array('vrai', $texts) && in_array('faux', $texts)) {
                    $type = 'Vrai ou faux';
                } else {
                    $type = 'Choix multiple';
                }
            }
            
            $this->parsedQuestions[] = [
                'type' => $type,
                'prompt' => $prompt,
                'points' => 1,
                'answers' => $answers
            ];
        }
    }

    public function import()
    {
        if (empty($this->parsedQuestions)) return;

        session()->put('imported_quiz', [
            'title' => $this->quizTitle,
            'description' => $this->quizDescription,
            'settings' => $this->quizSettings,
            'questions' => $this->parsedQuestions
        ]);

        return redirect()->route('quiz.create')->with('success', 'Le quiz a été importé avec succès !');
    }
};
?>

<div class="min-h-[calc(100vh-4rem)] bg-slate-100">
    <section class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        <a href="{{ route('quiz.create') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-teal-800 hover:text-teal-950">← Retour</a>
        <div class="mt-4">
            <flux:heading size="xl" class="text-3xl font-bold text-slate-900">Importer un quiz</flux:heading>
            <flux:text class="mt-2 text-sm text-slate-500">BeeQuizz vérifie le contenu avant de l’ajouter à votre quiz.</flux:text>
        </div>

        <div class="mt-7 grid items-start gap-5 lg:grid-cols-[20rem_minmax(0,1fr)]">
            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <label class="flex min-h-48 cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-teal-300 bg-teal-50/40 p-5 text-center transition hover:bg-teal-50">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-teal-100 text-teal-800">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15V4m0 0L8 8m4-4 4 4M5 15v4h14v-4" />
                        </svg>
                    </span>
                    <span class="mt-3 text-sm font-bold text-slate-800">
                        {{ $file ? $file->getClientOriginalName() : 'Choisir un fichier Markdown' }}
                    </span>
                    <span wire:loading wire:target="file" class="mt-1 text-xs text-teal-600">Chargement en cours...</span>
                    <input type="file" class="sr-only" wire:model="file" accept=".md,.markdown,.txt">
                </label>

                <div class="mt-5">
                    <flux:text class="mb-2 text-xs font-semibold text-slate-500">Structure attendue</flux:text>
                    <pre class="overflow-x-auto rounded-lg bg-slate-900 p-4 text-xs leading-5 text-slate-100">---
title: Mon Quiz
---
## Question 1
- [x] Bonne réponse
- [ ] Mauvaise réponse</pre>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
                    <div>
                        <flux:text class="text-[10px] font-bold uppercase tracking-widest text-teal-700">Aperçu</flux:text>
                        <flux:heading size="lg" class="mt-1 font-semibold">{{ $quizTitle ?: 'Questions détectées' }}</flux:heading>
                        @if($quizDescription)
                            <flux:text class="mt-1 text-sm text-slate-500">{{ $quizDescription }}</flux:text>
                        @endif
                    </div>
                    <flux:badge color="teal">{{ count($parsedQuestions) }} questions</flux:badge>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse ($parsedQuestions as $index => $question)
                        <div class="flex items-center gap-4 py-4">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-700">{{ $index + 1 }}</span>
                            <div class="min-w-0 flex-1">
                                <flux:text class="text-[10px] font-medium text-teal-700">{{ $question['type'] }}</flux:text>
                                <flux:text class="mt-1 text-sm font-semibold text-slate-900">{{ $question['prompt'] }}</flux:text>
                                <flux:text class="mt-1 text-xs text-slate-500">{{ count($question['answers']) }} réponse(s)</flux:text>
                            </div>
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-teal-50 text-xs font-bold text-teal-700">✓</span>
                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <flux:text class="text-sm text-slate-500">Sélectionnez un fichier pour voir l'aperçu des questions.</flux:text>
                        </div>
                    @endforelse
                </div>
            </section>
        </div>

        @if(count($parsedQuestions) > 0)
            <div class="mt-6 flex flex-wrap items-center justify-end gap-3">
                <flux:button href="{{ route('quiz.create') }}" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="import" variant="primary" icon="arrow-down-tray">Importer le quiz</flux:button>
            </div>
        @endif
    </section>
</div>
