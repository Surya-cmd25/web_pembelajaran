@props(['path' => null, 'number' => null])

{{-- Old attempts keep the image path of their snapshot; skip it if the teacher has since removed the file. --}}
@if ($path && Illuminate\Support\Facades\Storage::disk('public')->exists($path))
    <a href="{{ asset('storage/'.$path) }}" target="_blank" rel="noopener" class="mt-3 block w-fit max-w-full rounded-2xl border border-gray-200 bg-gray-50 overflow-hidden hover:border-blue-300 transition-colors" title="Buka gambar ukuran penuh">
        <img src="{{ asset('storage/'.$path) }}" alt="Gambar untuk soal{{ $number ? ' nomor '.$number : '' }}" loading="lazy" class="block max-h-72 sm:max-h-96 w-auto max-w-full object-contain">
    </a>
@endif
