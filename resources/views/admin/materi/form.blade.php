@php($materi = $materi ?? null)

<div class="bg-white rounded-2xl border border-gray-200/80 shadow-2xs p-5 space-y-5">
    <div>
        <label for="title" class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Judul Materi *</label>
        <input
            type="text"
            name="title"
            id="title"
            value="{{ old('title', $materi?->title) }}"
            required
            maxlength="255"
            placeholder="Contoh: Pengertian Nilai dan Norma Sosial"
            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('title') border-rose-300 @enderror"
        >
        @error('title')
            <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
        @enderror
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
        <div>
            <label for="slug" class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Slug *</label>
            <input
                type="text"
                name="slug"
                id="slug"
                value="{{ old('slug', $materi?->slug) }}"
                required
                maxlength="255"
                pattern="[a-z0-9]+(-[a-z0-9]+)*"
                title="Huruf kecil, angka, dan tanda hubung saja, misalnya pengertian-nilai"
                placeholder="pengertian-nilai-dan-norma-sosial"
                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('slug') border-rose-300 @enderror"
            >
            <p class="text-[11px] text-gray-400 mt-1.5">Bagian alamat halaman. Terisi otomatis dari judul; huruf kecil, angka, dan tanda hubung (-).</p>
            @error('slug')
                <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
            @enderror
            @unless ($materi)
                <script>
                    (() => {
                        // New materi only: changing an existing slug would break links students already have.
                        const title = document.getElementById('title');
                        const slug = document.getElementById('slug');
                        let auto = slug.value === '';
                        const toSlug = (v) => v.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-+|-+$/g, '');
                        title.addEventListener('input', () => { if (auto) slug.value = toSlug(title.value); });
                        slug.addEventListener('input', () => { auto = slug.value === ''; });
                    })();
                </script>
            @endunless
        </div>

        <div>
            <label for="sort_order" class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Urutan Tampil *</label>
            <input
                type="number"
                name="sort_order"
                id="sort_order"
                value="{{ old('sort_order', $materi?->sort_order ?? 1) }}"
                required
                min="1"
                class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('sort_order') border-rose-300 @enderror"
            >
            @error('sort_order')
                <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
            @enderror
        </div>
    </div>

    <div>
        <label for="summary" class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Ringkasan</label>
        <input
            type="text"
            name="summary"
            id="summary"
            value="{{ old('summary', $materi?->summary) }}"
            maxlength="255"
            placeholder="Ringkasan singkat yang tampil di kartu materi"
            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('summary') border-rose-300 @enderror"
        >
        @error('summary')
            <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="body" class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Isi Materi *</label>
        <div role="toolbar" aria-label="Format teks isi materi" aria-controls="body" class="flex items-center gap-1.5 mb-2">
            <button type="button" data-format="**" title="Tebal (Ctrl+B)" aria-label="Tebal" class="w-10 h-10 rounded-lg border border-gray-200 bg-white text-sm font-extrabold text-gray-700 hover:border-blue-300 hover:text-blue-600 transition-colors">B</button>
            <button type="button" data-format="*" title="Miring (Ctrl+I)" aria-label="Miring" class="w-10 h-10 rounded-lg border border-gray-200 bg-white text-sm font-serif italic font-bold text-gray-700 hover:border-blue-300 hover:text-blue-600 transition-colors">I</button>
            <span class="text-[11px] text-gray-400 ml-1">Blok teks lalu klik, atau tulis <code class="font-mono">**tebal**</code> / <code class="font-mono">*miring*</code></span>
        </div>
        <textarea
            name="body"
            id="body"
            rows="12"
            required
            placeholder="Tulis isi materi di sini..."
            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('body') border-rose-300 @enderror"
        >{{ old('body', $materi?->body) }}</textarea>
        <p class="text-[11px] text-gray-400 mt-1.5">Pisahkan paragraf dengan baris kosong. Untuk daftar, tulis tiap butir di baris baru dengan awalan <code class="font-mono">1.</code>, <code class="font-mono">a.</code>, atau <code class="font-mono">-</code>; tampilannya otomatis dirapikan.</p>
        @error('body')
            <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
        @enderror
        <script>
            (() => {
                const body = document.getElementById('body');

                // Wrap the selection in a Markdown marker, or unwrap it when it is already wrapped.
                const toggle = (marker) => {
                    const { selectionStart: start, selectionEnd: end, value } = body;
                    const len = marker.length;
                    const before = value.slice(start - len, start);
                    const after = value.slice(end, end + len);
                    // "*" must not match one star of a "**" bold marker.
                    const wrapped = before === marker && after === marker
                        && (len === 2 || (value[start - 2] !== '*' && value[end + 1] !== '*'));

                    body.focus();
                    if (wrapped) {
                        body.setSelectionRange(start - len, end + len);
                        insert(value.slice(start, end));
                        body.setSelectionRange(start - len, end - len);
                        return;
                    }
                    const text = value.slice(start, end) || (len === 2 ? 'teks tebal' : 'teks miring');
                    insert(marker + text + marker);
                    body.setSelectionRange(start + len, start + len + text.length);
                };

                // execCommand keeps the browser's undo history (Ctrl+Z); setRangeText is the fallback.
                const insert = (text) => {
                    if (!document.execCommand('insertText', false, text)) {
                        body.setRangeText(text);
                        body.dispatchEvent(new Event('input', { bubbles: true }));
                    }
                };

                document.querySelectorAll('[data-format]').forEach((btn) => btn.addEventListener('click', () => toggle(btn.dataset.format)));
                body.addEventListener('keydown', (e) => {
                    if (!(e.ctrlKey || e.metaKey) || e.altKey) return;
                    const key = e.key.toLowerCase();
                    if (key === 'b' || key === 'i') {
                        e.preventDefault();
                        toggle(key === 'b' ? '**' : '*');
                    }
                });
            })();
        </script>
    </div>

    <div>
        <label for="quote" class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Kutipan</label>
        <input
            type="text"
            name="quote"
            id="quote"
            value="{{ old('quote', $materi?->quote) }}"
            maxlength="255"
            placeholder="Kutipan penutup (opsional)"
            class="w-full rounded-xl border border-gray-200 bg-gray-50 px-4 py-2.5 text-sm text-gray-900 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 @error('quote') border-rose-300 @enderror"
        >
        @error('quote')
            <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="image" class="block text-xs font-bold uppercase tracking-wider text-gray-500 mb-1.5">Gambar Materi (opsional)</label>
        @if ($materi?->image_path)
            <div class="flex items-center gap-4 mb-3">
                <img src="{{ asset('storage/'.$materi->image_path) }}" alt="Gambar materi" class="w-32 h-20 rounded-xl object-cover border border-gray-200">
                <label class="flex items-center gap-2 text-xs font-bold text-rose-600 cursor-pointer">
                    <input type="checkbox" name="remove_image" value="1" class="w-4 h-4 rounded border-gray-300 text-rose-600 focus:ring-rose-500">
                    Hapus gambar ini
                </label>
            </div>
        @endif
        <input type="file" name="image" id="image" accept="image/png,image/jpeg,image/webp"
            class="block w-full text-sm text-gray-500 file:mr-3 file:px-4 file:py-2 file:rounded-lg file:border-0 file:bg-blue-50 file:text-blue-700 file:text-xs file:font-bold file:cursor-pointer">
        <p class="text-[11px] text-gray-400 mt-1.5">JPG/PNG/WEBP, maksimal 3 MB. Gambar tampil di halaman materi siswa.</p>
        @error('image')
            <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <input type="hidden" name="is_published" value="0">
        <label class="flex items-center gap-3 cursor-pointer">
            <input
                type="checkbox"
                name="is_published"
                id="is_published"
                value="1"
                @checked(old('is_published', $materi?->is_published ?? true))
                class="w-4 h-4 rounded border-gray-300 text-blue-600 focus:ring-blue-500"
            >
            <span class="text-sm font-bold text-gray-700">Terbitkan materi (tampil untuk siswa)</span>
        </label>
        @error('is_published')
            <p class="text-xs font-medium text-rose-600 mt-1.5">{{ $message }}</p>
        @enderror
    </div>
</div>

<div class="flex flex-wrap items-center gap-3 pt-6">
    <button type="submit" class="px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm transition-colors shadow-md shadow-blue-500/20">
        {{ $submitLabel ?? 'Simpan Materi' }}
    </button>
    <a href="{{ route('admin.materi.index') }}" class="px-6 py-2.5 rounded-xl bg-white border border-gray-200 text-gray-600 hover:text-gray-900 hover:border-gray-300 font-bold text-sm transition-colors">
        Batal
    </a>
</div>
