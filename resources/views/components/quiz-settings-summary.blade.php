@props([
    'duration' => null,
    'attempts' => 1,
    'questionOrder' => null,
    'resultDisplay' => null,
    'teacherControl' => null,
    'variant' => 'session',
])

@php
    use App\Enums\QuestionDuration;
    use App\Enums\QuestionOrder;
    use App\Enums\ResultDisplay;

    $rows = [
        'Durée par question' => (QuestionDuration::tryFrom((string) $duration) ?? QuestionDuration::NoLimit)->label(),
        'Tentatives' => $attempts !== '' && $attempts !== null ? $attempts : 1,
        'Ordre des questions' => (QuestionOrder::tryFrom((string) $questionOrder) ?? QuestionOrder::Defined)->label(),
        'Résultats' => (ResultDisplay::tryFrom((string) $resultDisplay) ?? ResultDisplay::AfterEach)->label(),
    ];

    if ($teacherControl !== null) {
        $rows['Contrôle enseignant'] = $teacherControl ? 'Activé' : 'Désactivé';
    }
@endphp

@if ($variant === 'compact')
    <div {{ $attributes->merge(['class' => 'mt-5 rounded-lg bg-teal-50 p-4']) }}>
        <p class="text-[10px] font-bold uppercase tracking-widest text-teal-700">Résumé de la configuration</p>
        <dl class="mt-3 divide-y divide-teal-100">
            @foreach ($rows as $label => $value)
                <div class="flex items-center justify-between gap-3 py-2 text-xs">
                    <dt class="text-teal-800">{{ $label }}</dt>
                    <dd class="text-right font-semibold text-teal-950">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
@else
    <aside {{ $attributes->merge(['class' => 'self-center lg:border-l lg:border-slate-300 lg:pl-10']) }}>
        <p class="border-b border-slate-300 pb-3 text-xs font-black uppercase tracking-widest text-teal-800">Paramètres du quiz</p>
        <dl class="mt-1 divide-y divide-slate-300">
            @foreach ($rows as $label => $value)
                <div class="flex items-center justify-between gap-6 py-3.5 text-sm">
                    <dt class="text-slate-500">{{ $label }}</dt>
                    <dd class="text-right font-bold text-slate-900">{{ $value }}</dd>
                </div>
            @endforeach
        </dl>
    </aside>
@endif
