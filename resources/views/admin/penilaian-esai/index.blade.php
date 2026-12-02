<x-admin-layout title="Penilaian Esai" active="esai">
    <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3">
        <div>
            <h2 class="text-2xl font-extrabold text-[#0F172A] tracking-tight">Penilaian Esai</h2>
            <p class="text-sm text-gray-500 font-medium mt-1">
                Jawaban esai yang menunggu nilai, dari yang paling lama dikumpulkan. Nilai akhir siswa muncul setelah semua esainya dinilai.
            </p>
        </div>
        <a href="{{ route('admin.soal-pilihan-ganda.hasil') }}" class="shrink-0 inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-700 hover:border-blue-300 hover:text-blue-600 transition-colors">
            Semua Hasil Pengerjaan
        </a>
    </div>

    @if (session('status'))
        <div role="status" class="rounded-2xl bg-emerald-50 text-emerald-700 border border-emerald-200/80 px-4 py-3 text-sm font-bold">{{ session('status') }}</div>
    @endif

    @forelse ($attempts as $attempt)
        @php
            $essays = collect($attempt->review ?? [])->filter(fn ($item) => ($item['type'] ?? 'pg') === 'esai');
            $isSubmitted = (int) old('attempt_id') === $attempt->id;
        @endphp
        <section id="attempt-{{ $attempt->id }}" class="scroll-mt-24 bg-slate-50/70 rounded-3xl border border-gray-200/80 p-4 sm:p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-10 h-10 rounded-full bg-blue-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                        {{ strtoupper(mb_substr($attempt->user->name, 0, 2)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
                            <p class="font-bold text-gray-900 truncate">{{ $attempt->user->name }}</p>
                            <x-difficulty-badge :level="$attempt->difficulty" />
                        </div>
                        <p class="text-xs text-gray-500">
                            Dikumpulkan {{ $attempt->created_at->translatedFormat('d F Y, H:i') }}
                            @if ($attempt->mcqTotal() > 0)
                                · PG benar {{ $attempt->score }}/{{ $attempt->mcqTotal() }}
                            @endif
                        </p>
                    </div>
                </div>
                <a href="{{ route('admin.soal-pilihan-ganda.hasil.show', $attempt) }}" class="text-xs font-bold text-blue-600 hover:text-blue-700">Lihat seluruh jawaban →</a>
            </div>

            <form method="POST" action="{{ route('admin.soal-pilihan-ganda.hasil.nilai', $attempt) }}" class="space-y-4">
                @csrf
                @method('PATCH')
                <input type="hidden" name="attempt_id" value="{{ $attempt->id }}">

                @foreach ($essays as $index => $item)
                    <x-essay-review-item :item="$item" :index="$index" who="Jawaban siswa" :grading="true"
                        :id-prefix="'attempt'.$attempt->id" :with-old="$isSubmitted" />
                @endforeach

                <div class="flex flex-col sm:flex-row sm:items-center justify-end gap-3">
                    <p class="text-xs text-gray-500 sm:mr-auto">Nilai akhir = rata-rata semua soal (PG benar = 100).</p>
                    <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-lg shadow-blue-500/20 transition-all">
                        Simpan Nilai {{ $attempt->user->name }}
                    </button>
                </div>
            </form>
        </section>
    @empty
        <div class="bg-white rounded-3xl border border-gray-200/80 p-10 text-center">
            <p class="text-base font-extrabold text-gray-900">Semua esai sudah dinilai</p>
            <p class="text-sm text-gray-500 mt-1">Jawaban esai baru dari siswa akan muncul di sini.</p>
        </div>
    @endforelse

    @if ($attempts->hasPages())
        <div>{{ $attempts->links() }}</div>
    @endif
</x-admin-layout>
