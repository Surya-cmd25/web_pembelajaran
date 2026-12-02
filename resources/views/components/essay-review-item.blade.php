@props(['item', 'index', 'who' => 'Jawabanmu', 'grading' => false, 'idPrefix' => 'essay', 'withOld' => true])

@php
    $essayScore = $item['essay_score'] ?? null;
    $hasAnswer = filled($item['answer_text'] ?? null);
    [$border, $chip] = match (true) {
        $essayScore === null => ['border-amber-200/80', 'bg-amber-500'],
        $essayScore >= 60 => ['border-emerald-200/80', 'bg-emerald-500'],
        default => ['border-rose-200/80', 'bg-rose-500'],
    };
    $inputId = $idPrefix.'_score_'.$index;
    // Several attempts can share one page; only the form that was submitted gets its old input and errors back.
    $value = $withOld ? old('essay_scores.'.$index, $essayScore) : $essayScore;
@endphp

<article data-essay class="bg-white rounded-3xl border {{ $border }} shadow-2xs p-5 sm:p-6">
    <div class="flex items-start gap-3.5">
        <span class="w-8 h-8 rounded-xl {{ $chip }} text-white text-sm font-extrabold flex items-center justify-center shrink-0">{{ $index + 1 }}</span>
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-block px-2.5 py-0.5 rounded-md bg-violet-50 text-violet-700 text-[10px] font-extrabold uppercase tracking-wider">Esai</span>
                @if (! $hasAnswer)
                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-rose-50 text-rose-700 text-[10px] font-extrabold uppercase tracking-wider">Tidak dijawab</span>
                @elseif ($essayScore === null)
                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-amber-50 text-amber-700 text-[10px] font-extrabold uppercase tracking-wider">Menunggu dinilai</span>
                @else
                    <span class="inline-block px-2.5 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[10px] font-extrabold uppercase tracking-wider">Nilai {{ $essayScore }}</span>
                @endif
            </div>
            <x-formatted-text :text="$item['question']" class="mt-2 text-sm sm:text-[15px] font-semibold text-gray-900 leading-relaxed" />
            <x-soal-image :path="$item['image_path'] ?? null" :number="$index + 1" />

            <div class="mt-4 rounded-2xl border border-gray-200 bg-slate-50/60 px-4 py-3">
                <p class="text-[10px] font-extrabold uppercase tracking-wider text-gray-500 mb-1">{{ $who }}</p>
                <p class="text-sm text-gray-800 leading-relaxed whitespace-pre-line break-words">{{ $hasAnswer ? $item['answer_text'] : '—' }}</p>
            </div>

            @if (! empty($item['explanation']))
                <div class="mt-3 text-xs text-gray-600 bg-slate-50 border border-slate-100 rounded-xl p-3">
                    <p class="font-bold text-gray-800 mb-1">Kunci jawaban / pembahasan:</p>
                    <x-formatted-text :text="$item['explanation']" />
                </div>
            @endif

            @if ($grading && $hasAnswer)
                <div class="mt-4 flex flex-wrap items-center gap-2">
                    <label for="{{ $inputId }}" class="text-xs font-bold text-gray-700 mr-1">Nilai esai (0–100)</label>
                    <input type="number" id="{{ $inputId }}" name="essay_scores[{{ $index }}]" min="0" max="100" inputmode="numeric"
                        value="{{ $value }}"
                        class="w-24 rounded-xl border border-gray-200 bg-white px-3 py-2 text-sm font-bold text-gray-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition">
                    <div class="flex flex-wrap gap-1.5" role="group" aria-label="Isi cepat nilai">
                        @foreach ([0, 50, 75, 100] as $quick)
                            <button type="button" onclick="document.getElementById('{{ $inputId }}').value = {{ $quick }}"
                                class="min-w-10 h-9 px-2.5 rounded-lg border border-gray-200 bg-white text-xs font-bold text-gray-600 hover:border-blue-300 hover:text-blue-600 transition-colors">{{ $quick }}</button>
                        @endforeach
                    </div>
                    @if ($withOld)
                        @error('essay_scores.'.$index)
                            <p class="w-full text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    @endif
                </div>
            @endif
        </div>
    </div>
</article>
