<x-dashboard-layout title="Mengerjakan Soal" active="soal">
    <div class="sticky top-20 z-20 -mx-1 px-1 pt-1 pb-2">
        <div class="bg-white/95 backdrop-blur rounded-2xl border border-gray-200/80 shadow-sm px-4 py-3 flex items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <p class="text-sm font-extrabold text-gray-900">Soal</p>
                    <x-difficulty-badge :level="$level" />
                </div>
                <p id="answeredHint" class="text-[11px] font-semibold text-gray-400">0 dari {{ $questions->count() }} soal terjawab</p>
            </div>
            <div class="flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-900 text-white">
                <svg class="w-4 h-4 text-amber-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span id="countdown" class="font-mono text-base font-bold tracking-widest">--:--</span>
            </div>
        </div>
    </div>

    <form id="soalForm" class="space-y-5">
        @if ($level)
            <input type="hidden" name="level" value="{{ $level }}">
        @endif

        @foreach ($questions as $index => $item)
            <fieldset data-question-id="{{ $item['id'] }}" class="question-card bg-white rounded-3xl border border-gray-200/80 shadow-2xs p-5 sm:p-6">
                <legend class="sr-only">Soal {{ $index + 1 }}</legend>
                <div class="flex items-start gap-3.5">
                    <span class="w-8 h-8 rounded-xl bg-slate-900 text-white text-sm font-extrabold flex items-center justify-center shrink-0">{{ $index + 1 }}</span>
                    <div class="min-w-0 flex-1">
                        @if ($item['type'] === 'esai')
                            <span class="inline-block mb-1.5 px-2 py-0.5 rounded-md bg-violet-50 text-violet-700 text-[10px] font-extrabold uppercase tracking-wider">Esai</span>
                        @endif
                        <x-formatted-text id="q{{ $item['id'] }}" :text="$item['question']" class="text-sm sm:text-[15px] font-semibold text-gray-900 leading-relaxed" />
                        <x-soal-image :path="$item['image_path'] ?? null" :number="$index + 1" />
                        @if ($item['type'] === 'esai')
                            <textarea name="answers[{{ $item['id'] }}]" rows="5" maxlength="5000" aria-labelledby="q{{ $item['id'] }}" placeholder="Tulis jawabanmu di sini…"
                                class="mt-4 w-full rounded-2xl border border-gray-200 bg-white px-4 py-3 text-sm text-gray-800 placeholder-gray-400 leading-relaxed focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition"></textarea>
                        @endif
                        <div class="mt-4 space-y-2.5">
                            @foreach ($item['options'] as $optionIndex => $option)
                                <label class="flex items-start gap-3 rounded-2xl border border-gray-200 bg-white px-4 py-3 cursor-pointer transition-all hover:border-blue-300 hover:bg-blue-50/40 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50">
                                    <input type="radio" name="answers[{{ $item['id'] }}]" value="{{ $optionIndex }}" class="mt-0.5 w-4 h-4 text-blue-600 border-gray-300 focus:ring-blue-500 shrink-0">
                                    <span class="min-w-0 break-words text-sm text-gray-700 leading-snug"><span class="font-bold text-gray-500 mr-1.5">{{ chr(65 + $optionIndex) }}.</span>{{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>
            </fieldset>
        @endforeach

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 justify-end">
            <p id="submitError" class="hidden text-xs font-semibold text-rose-600 sm:mr-auto"></p>
            <button id="submitBtn" type="submit" class="px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold shadow-lg shadow-blue-500/25 transition-all disabled:opacity-50 disabled:cursor-not-allowed">
                Selesai &amp; Kumpulkan
            </button>
        </div>
    </form>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                const form = document.getElementById('soalForm');
                const submitBtn = document.getElementById('submitBtn');
                const submitError = document.getElementById('submitError');
                const answeredHint = document.getElementById('answeredHint');
                const countdown = document.getElementById('countdown');
                const total = {{ $questions->count() }};
                // Server-side clock: a reload continues the same exam with the time that is left.
                let remaining = {{ $remainingSeconds }};
                // Draft of the answers on this device, so a reload, crash or expired login does not wipe typed essays.
                const draftKey = 'soal-draft:{{ auth()->id() }}:{{ $level ?? 'semua' }}';
                let submitting = false;
                let timer = null;

                const answered = () => new Set([
                    ...[...form.querySelectorAll('input[type=radio]:checked')].map((i) => i.name),
                    ...[...form.querySelectorAll('textarea')].filter((t) => t.value.trim() !== '').map((t) => t.name),
                ]).size;
                const pad = (n) => String(n).padStart(2, '0');
                const renderTime = () => {
                    countdown.textContent = `${pad(Math.floor(remaining / 60))}:${pad(remaining % 60)}`;
                    countdown.classList.toggle('text-rose-300', remaining <= 60);
                };

                const updateHint = () => { answeredHint.textContent = `${answered()} dari ${total} soal terjawab`; };

                const saveDraft = () => {
                    const data = {};
                    form.querySelectorAll('input[type=radio]:checked, textarea').forEach((el) => { if (el.value.trim() !== '') data[el.name] = el.value; });
                    try { localStorage.setItem(draftKey, JSON.stringify(data)); } catch (e) { /* storage full or disabled: answers stay in the page */ }
                };
                const restoreDraft = () => {
                    let data = {};
                    try { data = JSON.parse(localStorage.getItem(draftKey) || '{}'); } catch (e) { return; }
                    Object.entries(data).forEach(([name, value]) => {
                        const radio = form.querySelector(`input[type=radio][name="${CSS.escape(name)}"][value="${CSS.escape(value)}"]`);
                        const area = form.querySelector(`textarea[name="${CSS.escape(name)}"]`);
                        if (radio) radio.checked = true;
                        else if (area) area.value = value;
                    });
                };

                form.addEventListener('change', () => { updateHint(); saveDraft(); });
                form.addEventListener('input', () => { updateHint(); saveDraft(); });
                window.addEventListener('beforeunload', (e) => {
                    if (!submitting && answered() > 0) { e.preventDefault(); e.returnValue = ''; }
                });

                const submit = async (auto = false) => {
                    if (submitting) return;
                    const left = total - answered();
                    if (!auto && left > 0 && !confirm(`Masih ada ${left} soal belum dijawab. Kumpulkan sekarang?`)) return;

                    submitting = true;
                    submitBtn.disabled = true;
                    submitBtn.textContent = 'Mengirim…';
                    clearInterval(timer);

                    try {
                        const fd = new FormData(form);
                        fd.append('_token', '{{ csrf_token() }}');
                        const res = await fetch('{{ route('soal.submit') }}', { method: 'POST', headers: { 'Accept': 'application/json' }, body: fd });
                        const data = await res.json().catch(() => ({}));
                        if (res.status === 419 || res.status === 401) {
                            throw new Error('Sesi login sudah habis. Jawabanmu tersimpan di perangkat ini: masuk lagi, lalu buka level soal ini untuk mengirimnya.');
                        }
                        if (!res.ok) throw new Error(data.message || 'Gagal mengirim jawaban. Periksa koneksi lalu coba lagi.');
                        localStorage.removeItem(draftKey);
                        window.location.href = data.redirect;
                    } catch (err) {
                        submitting = false;
                        submitBtn.disabled = false;
                        submitBtn.textContent = 'Selesai & Kumpulkan';
                        submitError.textContent = err.message || 'Terjadi kesalahan. Coba lagi.';
                        submitError.classList.remove('hidden');
                    }
                };

                form.addEventListener('submit', (e) => { e.preventDefault(); submit(false); });

                restoreDraft();
                updateHint();
                renderTime();
                timer = setInterval(() => {
                    remaining -= 1;
                    renderTime();
                    if (remaining <= 0) { clearInterval(timer); submit(true); }
                }, 1000);
            });
        </script>
    @endpush
</x-dashboard-layout>
