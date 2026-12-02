@php
    $pct = $attempt->grade;
    $tone = $pct === null ? 'bg-amber-100 text-amber-700' : ($pct >= 80 ? 'bg-emerald-100 text-emerald-700' : ($pct >= 60 ? 'bg-blue-100 text-blue-700' : 'bg-rose-100 text-rose-700'));
@endphp
<x-admin-layout title="Review Pengerjaan" active="soal">
    <div class="space-y-6">
        <div>
            <a href="{{ route('admin.soal-pilihan-ganda.hasil') }}" class="text-xs font-bold text-gray-500 hover:text-blue-600">← Hasil Pengerjaan Siswa</a>
            <h2 class="text-2xl font-extrabold text-[#0F172A] tracking-tight mt-1">Review Pengerjaan</h2>
        </div>

        <section class="bg-white rounded-2xl border border-gray-200/80 shadow-2xs p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center gap-4 justify-between">
            <div class="flex items-center gap-4">
                <div class="w-20 h-20 rounded-2xl {{ $tone }} flex flex-col items-center justify-center">
                    <span class="text-2xl font-extrabold leading-none">{{ $pct ?? '…' }}</span>
                    <span class="text-[10px] font-bold uppercase tracking-wider mt-1">Nilai</span>
                </div>
                <div>
                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                        <h3 class="text-base font-extrabold text-gray-900">{{ $attempt->user->name ?? 'Siswa dihapus' }}</h3>
                        <x-difficulty-badge :level="$attempt->difficulty" />
                    </div>
                    <p class="text-xs text-gray-500 mt-0.5">{{ $attempt->user->email ?? '' }}</p>
                    <p class="text-xs text-gray-500 mt-1">
                        @if ($attempt->mcqTotal() > 0)
                            <span class="font-bold text-emerald-700">{{ $attempt->score }} benar</span> ·
                            <span class="font-bold text-rose-600">{{ $attempt->mcqTotal() - $attempt->score }} salah</span> ·
                        @endif
                        @if ($attempt->essayTotal() > 0)
                            <span class="font-bold text-violet-700">{{ $attempt->essayTotal() }} esai</span> ·
                        @endif
                        {{ $attempt->created_at->translatedFormat('d F Y, H:i') }}
                        @if ($attempt->duration_seconds !== null)
                            · durasi {{ sprintf('%d:%02d', intdiv($attempt->duration_seconds, 60), $attempt->duration_seconds % 60) }}
                        @endif
                    </p>
                </div>
            </div>
        </section>

        @if (session('status'))
            <div class="rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 px-4 py-3 text-sm font-bold">{{ session('status') }}</div>
        @endif

        @php($gradable = collect($attempt->review ?? [])->contains(fn ($item) => ($item['type'] ?? 'pg') === 'esai' && filled($item['answer_text'] ?? null)))

        @if ($gradable)
            <form method="POST" action="{{ route('admin.soal-pilihan-ganda.hasil.nilai', $attempt) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <x-mcq-review :review="$attempt->review ?? []" who="Jawaban siswa" :grading="true" />
                <div class="sticky bottom-4 flex flex-col sm:flex-row sm:items-center justify-end gap-3 bg-white/95 backdrop-blur rounded-2xl border border-gray-200 shadow-lg px-4 py-3">
                    <p class="text-xs text-gray-500 sm:mr-auto">Nilai akhir = rata-rata semua soal (PG benar = 100).</p>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-lg shadow-blue-500/20 transition-all">Simpan Nilai Esai</button>
                </div>
            </form>
        @else
            <x-mcq-review :review="$attempt->review ?? []" who="Jawaban siswa" />
        @endif
    </div>
</x-admin-layout>
