@php
    $question = $question ?? null;
    $nextSortOrder = $nextSortOrder ?? 1;
    $options = old('options', $question->options ?? ['', '', '', '']);
    $oldCorrect = (int) old('correct_index', $question->correct_index ?? 0);
    $type = old('type', $question->type ?? 'pg');

    // Always render exactly 4 option rows.
    $options = array_pad(array_values((array) ($options ?? [])), 4, '');
    $options = array_slice($options, 0, 4);
@endphp

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" class="space-y-6">
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="bg-white rounded-2xl border border-gray-200/80 shadow-2xs p-6 sm:p-8 space-y-5">
        <h3 class="text-base font-extrabold text-[#0F172A] border-b border-gray-100 pb-4">Detail Soal</h3>

        <!-- Tipe Soal -->
        <div>
            <span class="block text-sm font-bold text-gray-700 mb-2">Tipe Soal</span>
            <div class="flex flex-wrap gap-3">
                @foreach ($types as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="type" value="{{ $value }}" required @checked($type === $value) class="question-type peer sr-only">
                        <span class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-600 transition-all peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700 peer-checked:ring-2 peer-checked:ring-blue-200 peer-focus-visible:ring-2 peer-focus-visible:ring-blue-400">
                            {{ $label }}
                        </span>
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-gray-400">Pilihan ganda dinilai otomatis. Esai dijawab bebas oleh siswa lalu dinilai guru (0–100) di halaman Hasil.</p>
            @error('type')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Soal -->
        <div>
            <label for="question" class="block text-sm font-bold text-gray-700 mb-1.5">Pertanyaan</label>
            <textarea id="question" name="question" rows="5" maxlength="1000" required aria-describedby="questionHint" placeholder="Tulis pertanyaan..."
                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition">{{ old('question', $question->question ?? '') }}</textarea>
            <p id="questionHint" class="mt-1.5 text-xs text-gray-400">Untuk daftar, tulis tiap butir di baris baru dengan awalan <code class="font-mono">1.</code>, <code class="font-mono">a.</code>, atau <code class="font-mono">-</code>; tampilannya otomatis dirapikan untuk siswa.</p>
            @error('question')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Gambar Soal -->
        <div>
            <label for="image" class="block text-sm font-bold text-gray-700 mb-1.5">Gambar Soal (Opsional)</label>
            @if ($question?->image_path)
                <div class="flex flex-wrap items-center gap-4 mb-3">
                    <img src="{{ asset('storage/'.$question->image_path) }}" alt="Gambar soal saat ini" class="h-24 w-auto max-w-full rounded-xl object-contain border border-gray-200 bg-gray-50">
                    <label class="flex items-center gap-2 text-xs font-bold text-rose-600 cursor-pointer">
                        <input type="checkbox" name="remove_image" value="1" class="w-4 h-4 rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                        Hapus gambar ini
                    </label>
                </div>
            @endif
            <input type="file" name="image" id="image" accept="image/png,image/jpeg,image/webp"
                class="block w-full text-sm text-gray-500 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:text-xs file:font-bold file:cursor-pointer">
            <img id="imagePreview" alt="Pratinjau gambar soal" class="hidden mt-3 h-32 w-auto max-w-full rounded-xl object-contain border border-gray-200 bg-gray-50">
            <p class="text-[11px] text-gray-400 mt-1.5">JPG/PNG/WEBP, maksimal 3 MB. Tampil di bawah pertanyaan, misalnya foto peristiwa, tabel, atau grafik.</p>
            @error('image')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Level Kesulitan -->
        <div>
            <span class="block text-sm font-bold text-gray-700 mb-2">Level Kesulitan</span>
            <div class="flex flex-wrap gap-3">
                @foreach ($levels as $value => $label)
                    <label class="cursor-pointer">
                        <input type="radio" name="difficulty" value="{{ $value }}" required
                            @checked(old('difficulty', $question->difficulty ?? $defaultDifficulty) === $value)
                            class="peer sr-only">
                        <span class="inline-flex items-center gap-2 rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm font-bold text-gray-600 transition-all peer-checked:border-blue-600 peer-checked:bg-blue-50 peer-checked:text-blue-700 peer-checked:ring-2 peer-checked:ring-blue-200">
                            {{ $label }}
                        </span>
                    </label>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-gray-400">Soal dikelompokkan ke dalam kartu level yang dipilih siswa saat mengerjakan.</p>
            @error('difficulty')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Pilihan Jawaban -->
        <div id="pgFields" @class(['hidden' => $type === 'esai'])>
            <span class="block text-sm font-bold text-gray-700 mb-2">Pilihan Jawaban <span class="text-gray-400 font-medium">(pilih radio pada jawaban yang benar)</span></span>
            <div class="space-y-3">
                @foreach ($options as $index => $option)
                    <div class="flex items-center gap-3 rounded-xl border border-gray-200 bg-white px-4 py-2.5 focus-within:border-blue-500 focus-within:ring-2 focus-within:ring-blue-100 transition">
                        <label class="flex items-center shrink-0 cursor-pointer" title="Tandai sebagai jawaban benar">
                            <input type="radio" name="correct_index" value="{{ $index }}" required
                                @checked($oldCorrect === $index)
                                class="w-4 h-4 text-blue-600 border-gray-300 focus:ring-blue-500">
                        </label>
                        <span class="text-xs font-bold text-gray-400 shrink-0">{{ chr(65 + $index) }}</span>
                        <input type="text" name="options[{{ $index }}]" maxlength="500" value="{{ $option }}" required @disabled($type === 'esai') placeholder="Pilihan jawaban {{ chr(65 + $index) }}"
                            class="flex-1 border-0 bg-transparent px-0 py-1 text-sm text-gray-800 placeholder-gray-400 focus:outline-none focus:ring-0">
                    </div>
                @endforeach
            </div>
            @error('options')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
            @error('options.*')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
            @error('correct_index')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <!-- Penjelasan -->
        <div>
            <label for="explanation" class="block text-sm font-bold text-gray-700 mb-1.5">
                <span data-type-label="pg" @class(['hidden' => $type === 'esai'])>Penjelasan (Opsional)</span>
                <span data-type-label="esai" @class(['hidden' => $type !== 'esai'])>Kunci Jawaban / Pembahasan (Opsional)</span>
            </label>
            <textarea id="explanation" name="explanation" rows="3" maxlength="1000" placeholder="Jelaskan jawaban yang benar..."
                class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition">{{ old('explanation', $question->explanation ?? '') }}</textarea>
            @error('explanation')
                <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
            @enderror
        </div>

        <div class="grid sm:grid-cols-3 gap-5">
            <!-- Urutan -->
            <div>
                <label for="sort_order" class="block text-sm font-bold text-gray-700 mb-1.5">Urutan Tampil</label>
                <input type="number" id="sort_order" name="sort_order" min="1" max="100" value="{{ old('sort_order', $question->sort_order ?? $nextSortOrder) }}" required
                    class="w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition">
                @error('sort_order')
                    <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Status Aktif -->
            <div class="sm:col-span-2 flex items-end pb-1">
                <div class="flex items-center gap-3 rounded-xl bg-gray-50 border border-gray-100 px-4 py-3 w-full">
                    <input type="checkbox" id="is_active" name="is_active" value="1"
                        @checked(old('is_active', $question->is_active ?? true))
                        class="w-4 h-4 text-blue-600 border-gray-300 rounded focus:ring-blue-500">
                    <label for="is_active" class="text-sm font-bold text-gray-700 cursor-pointer">Tampilkan ke siswa (aktif)</label>
                </div>
            </div>
        </div>
        @error('is_active')
            <p class="text-xs font-semibold text-rose-600">{{ $message }}</p>
        @enderror
    </div>

    <!-- Actions -->
    <div class="flex items-center justify-end gap-3">
        <a href="{{ route('admin.soal-pilihan-ganda.index') }}" class="rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50 transition-all">
            Batal
        </a>
        <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-lg shadow-blue-500/20 transition-all">
            {{ $question ? 'Simpan Perubahan' : 'Simpan Soal' }}
        </button>
    </div>
</form>

<script>
    document.getElementById('image').addEventListener('change', (e) => {
        const preview = document.getElementById('imagePreview');
        const file = e.target.files[0];
        preview.classList.toggle('hidden', !file);
        if (file) preview.src = URL.createObjectURL(file);
    });

    // Multiple-choice fields are hidden and disabled for essays so the browser neither requires nor submits them.
    document.querySelectorAll('.question-type').forEach((radio) => radio.addEventListener('change', () => {
        const essay = radio.value === 'esai';
        const pg = document.getElementById('pgFields');
        pg.classList.toggle('hidden', essay);
        pg.querySelectorAll('input').forEach((input) => { input.disabled = essay; });
        document.querySelectorAll('[data-type-label]').forEach((el) => el.classList.toggle('hidden', el.dataset.typeLabel !== radio.value));
    }));
</script>
