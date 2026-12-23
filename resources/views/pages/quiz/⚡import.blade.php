<?php

use App\Enums\QuestionType;
use App\Services\MarkdownParser;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Component;
use Livewire\WithFileUploads;
use Symfony\Component\HttpFoundation\StreamedResponse;

new class extends Component
{
    use WithFileUploads;

    public $file;

    public array $parsedQuestions = [];

    public string $quizTitle = '';

    public string $quizDescription = '';

    public array $quizSettings = [];

    public string $githubUrl = '';

    public string $rawMarkdown = '';

    public bool $isEditingMarkdown = false;

    public function updatedFile(MarkdownParser $parser): void
    {
        $this->resetValidation(['file', 'githubUrl', 'rawMarkdown']);
        $this->validate(['file' => 'required|file|mimes:md,markdown,txt|max:2048']);

        $this->loadMarkdown($this->file->get(), $parser, 'file');
    }

    public function importFromGithub(MarkdownParser $parser): void
    {
        $this->resetValidation(['file', 'githubUrl', 'rawMarkdown']);

        try {
            $content = $parser->fetchGithubMarkdown($this->githubUrl);
        } catch (ConnectionException) {
            $this->addError('githubUrl', 'Impossible de joindre GitHub. Réessayez dans quelques instants.');

            return;
        } catch (InvalidArgumentException|RuntimeException $exception) {
            $this->addError('githubUrl', $exception->getMessage());

            return;
        }

        $this->loadMarkdown($content, $parser, 'githubUrl');
    }

    public function setMarkdownMode(bool $isEditing, MarkdownParser $parser): void
    {
        $this->isEditingMarkdown = $isEditing;

        if (! $this->isEditingMarkdown && $this->rawMarkdown !== '') {
            $this->resetValidation('rawMarkdown');
            $this->parseMarkdown($this->rawMarkdown, $parser, 'rawMarkdown');
        }
    }

    public function import(): void
    {
        if ($this->parsedQuestions === []) {
            return;
        }

        session()->put('current_quiz', [
            'title' => $this->quizTitle,
            'description' => $this->quizDescription,
            'settings' => $this->quizSettings,
            'questions' => $this->parsedQuestions,
        ]);

        session()->flash('success', 'Le quiz a été importé avec succès !');

        $this->redirectRoute('quiz.create');
    }

    public function exportMarkdown(MarkdownParser $parser): StreamedResponse
    {
        $markdown = $parser->generate([
            'title' => $this->quizTitle,
            'description' => $this->quizDescription,
            'settings' => $this->quizSettings,
            'questions' => $this->parsedQuestions,
        ]);

        $filename = (Str::slug($this->quizTitle) ?: 'quiz').'.md';

        return response()->streamDownload(function () use ($markdown): void {
            echo $markdown;
        }, $filename, [
            'Content-Type' => 'text/markdown',
        ]);
    }

    public function render(): View
    {
        return $this->view()->title('Importer un quiz');
    }

    private function loadMarkdown(string $content, MarkdownParser $parser, string $errorField): void
    {
        $this->rawMarkdown = $content;
        $this->parseMarkdown($content, $parser, $errorField);
    }

    private function parseMarkdown(string $content, MarkdownParser $parser, string $errorField): void
    {
        try {
            $quiz = $parser->parse($content);
        } catch (InvalidArgumentException $exception) {
            $this->addError($errorField, $exception->getMessage());

            return;
        }

        $this->quizTitle = $quiz['title'];
        $this->quizDescription = $quiz['description'];
        $this->quizSettings = $quiz['settings'];
        $this->parsedQuestions = $quiz['questions'];
    }
};
?>

@php
    $questionCount = count($parsedQuestions);
@endphp

<section class="mx-auto w-full max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
    <flux:button href="{{ route('quiz.create') }}" variant="ghost" size="sm" icon="arrow-left" class="-ml-3">Retour</flux:button>

    <div class="mt-4">
        <flux:heading size="xl" class="text-3xl font-bold text-slate-900">Importer un quiz</flux:heading>
        <flux:text class="mt-2 text-sm text-slate-500">{{ config('app.name') }} vérifie le contenu avant de l’ajouter à votre quiz.</flux:text>
    </div>

    <div class="mt-7 grid items-start gap-5 lg:grid-cols-[20rem_minmax(0,1fr)]">
        <section class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <label class="flex min-h-48 cursor-pointer flex-col items-center justify-center rounded-xl border border-dashed border-teal-300 bg-teal-50/40 p-5 text-center transition hover:bg-teal-50">
                <span class="flex size-12 items-center justify-center rounded-xl bg-teal-100 text-teal-800">
                    <flux:icon.arrow-up-tray class="size-6" />
                </span>
                <span class="mt-3 text-sm font-bold text-slate-800">
                    {{ $file ? $file->getClientOriginalName() : 'Choisir un fichier Markdown' }}
                </span>
                <span wire:loading wire:target="file" class="mt-1 text-xs text-teal-600">Chargement en cours...</span>
                <input type="file" class="sr-only" wire:model="file" accept=".md,.markdown,.txt">
            </label>

            @error('file')
                <p class="mt-2 text-sm font-semibold text-rose-600">{{ $message }}</p>
            @enderror

            <form wire:submit="importFromGithub" class="mt-5 border-t border-slate-100 pt-5">
                <flux:text class="mb-2 text-xs font-semibold text-slate-500">Ou importer depuis GitHub</flux:text>
                <flux:input type="url" wire:model="githubUrl" label="URL du fichier .md" placeholder="https://github.com/chemin/quiz.md" required />
                <flux:button type="submit" variant="primary" class="mt-3 w-full">
                    <span wire:loading.remove wire:target="importFromGithub">Charger le fichier</span>
                    <span wire:loading wire:target="importFromGithub">Lecture de GitHub...</span>
                </flux:button>
            </form>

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
                    @if ($quizDescription)
                        <flux:text class="mt-1 text-sm text-slate-500">{{ $quizDescription }}</flux:text>
                    @endif
                </div>

                <div class="flex items-center gap-3">
                    <flux:badge color="teal">{{ $questionCount }} {{ $questionCount === 1 ? 'question' : 'questions' }}</flux:badge>

                    @if ($rawMarkdown !== '')
                        <div class="flex rounded-lg bg-slate-100 p-1 text-xs font-semibold">
                            <button
                                type="button"
                                wire:click="setMarkdownMode(false)"
                                class="{{ ! $isEditingMarkdown ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }} rounded-md px-3 py-1.5 transition"
                            >
                                Aperçu
                            </button>
                            <button
                                type="button"
                                wire:click="setMarkdownMode(true)"
                                class="{{ $isEditingMarkdown ? 'bg-white text-slate-800 shadow-sm' : 'text-slate-500 hover:text-slate-800' }} rounded-md px-3 py-1.5 transition"
                            >
                                Éditer
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            @error('rawMarkdown')
                <p class="mt-4 text-sm font-semibold text-rose-600">{{ $message }}</p>
            @enderror

            @if ($isEditingMarkdown)
                <div class="mt-5">
                    <textarea
                        wire:model="rawMarkdown"
                        rows="18"
                        class="w-full rounded-lg border border-slate-300 bg-slate-50 p-4 font-mono text-sm leading-relaxed text-slate-800 focus:border-teal-500 focus:ring-teal-500"
                        placeholder="Collez ou modifiez votre markdown ici..."
                    ></textarea>
                    <div class="mt-3 flex justify-end">
                        <flux:button wire:click="setMarkdownMode(false)" variant="primary" size="sm">
                            Mettre à jour l’aperçu
                        </flux:button>
                    </div>
                </div>
            @else
                <div class="divide-y divide-slate-100">
                    @forelse ($parsedQuestions as $index => $question)
                        @php($type = App\Enums\QuestionType::tryFrom((string) ($question['type'] ?? '')))
                        <div wire:key="parsed-question-{{ $index }}" class="flex items-center gap-4 py-4">
                            <span class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-700">
                                {{ $index + 1 }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <flux:text class="text-[10px] font-medium text-teal-700">{{ $type?->label() ?? $question['type'] }}</flux:text>
                                <flux:text class="mt-1 text-sm font-semibold text-slate-900">{{ $question['prompt'] }}</flux:text>
                                <flux:text class="mt-1 text-xs text-slate-500">
                                    {{ count($question['answers']) }} {{ count($question['answers']) === 1 ? 'réponse' : 'réponses' }}
                                </flux:text>
                            </div>
                            <span class="flex size-6 shrink-0 items-center justify-center rounded-full bg-teal-50 text-xs font-bold text-teal-700">✓</span>
                        </div>
                    @empty
                        <div class="py-12 text-center">
                            <flux:text class="text-sm text-slate-500">Sélectionnez un fichier pour voir l’aperçu des questions.</flux:text>
                        </div>
                    @endforelse
                </div>
            @endif
        </section>
    </div>

    @if ($questionCount > 0 && ! $isEditingMarkdown)
        <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
            <flux:button wire:click="exportMarkdown" variant="subtle" icon="arrow-down-tray">
                Exporter en .md
            </flux:button>

            <div class="flex items-center gap-3">
                <flux:button href="{{ route('quiz.create') }}" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="import" variant="primary" icon="arrow-right">Importer le quiz</flux:button>
            </div>
        </div>
    @endif
</section>
