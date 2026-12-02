@php
    $input = 'w-full rounded-xl border border-gray-200 bg-white px-4 py-2.5 text-sm text-gray-800 placeholder-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition';
@endphp

<x-admin-layout title="Edit Siswa" active="siswa">
    <div class="max-w-2xl mx-auto space-y-6">
        <div>
            <a href="{{ route('admin.siswa.index') }}" class="inline-flex items-center gap-1.5 text-sm font-bold text-gray-500 hover:text-blue-600 transition-colors mb-3">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
                Kembali ke data siswa
            </a>
            <h2 class="text-2xl font-extrabold text-[#0F172A] tracking-tight">Edit Siswa</h2>
            <p class="text-sm text-gray-500 font-medium mt-1">Perbarui data akun <span class="font-bold text-gray-700">{{ $student->name }}</span>.</p>
        </div>

        <form method="POST" action="{{ route('admin.siswa.update', $student) }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-2xs p-6 sm:p-8 space-y-5">
                <h3 class="text-base font-extrabold text-[#0F172A] border-b border-gray-100 pb-4">Informasi Akun</h3>

                <div>
                    <label for="name" class="block text-sm font-bold text-gray-700 mb-1.5">Nama Lengkap</label>
                    <input type="text" id="name" name="name" maxlength="255" value="{{ old('name', $student->name) }}" required autocomplete="off" class="{{ $input }}">
                    @error('name')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-bold text-gray-700 mb-1.5">Email</label>
                    <input type="email" id="email" name="email" maxlength="255" value="{{ old('email', $student->email) }}" required autocomplete="off" class="{{ $input }}">
                    @error('email')
                        <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>

            <div class="bg-white rounded-2xl border border-gray-200/80 shadow-2xs p-6 sm:p-8 space-y-5">
                <div class="border-b border-gray-100 pb-4">
                    <h3 class="text-base font-extrabold text-[#0F172A]">Atur Ulang Kata Sandi</h3>
                    <p class="text-xs text-gray-500 mt-1">Kosongkan jika kata sandi siswa tidak ingin diubah.</p>
                </div>

                <div class="grid sm:grid-cols-2 gap-5">
                    <div>
                        <label for="password" class="block text-sm font-bold text-gray-700 mb-1.5">Kata Sandi Baru</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" class="{{ $input }}">
                        @error('password')
                            <p class="mt-1.5 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-bold text-gray-700 mb-1.5">Konfirmasi Kata Sandi</label>
                        <input type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" class="{{ $input }}">
                    </div>
                </div>
            </div>

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('admin.siswa.index') }}" class="rounded-xl border border-gray-200 bg-white px-5 py-2.5 text-sm font-bold text-gray-700 hover:bg-gray-50 transition-all">
                    Batal
                </a>
                <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-bold px-5 py-2.5 rounded-xl shadow-lg shadow-blue-500/20 transition-all">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</x-admin-layout>
