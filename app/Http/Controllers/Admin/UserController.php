<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * List all students with their learning statistics.
     */
    public function index(Request $request): View
    {
        $q = $request->query('q');

        $students = User::where('role', 'siswa')
            ->withCount(['recordings', 'activities' => fn ($query) => $query->whereNotNull('completed_at')])
            ->with([
                'quizAttempts' => fn ($query) => $query->latest()->take(1),
                'mcqAttempts' => fn ($query) => $query->latest()->take(1),
            ])
            ->when($q, fn ($query, $term) => $query->where(
                fn ($where) => $where->where('name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
            ))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.siswa.index', [
            'students' => $students,
            'q' => $q,
        ]);
    }

    /**
     * Show the form for editing a student.
     */
    public function edit(User $siswa): View
    {
        abort_unless($siswa->role === 'siswa', 404);

        return view('admin.siswa.edit', ['student' => $siswa]);
    }

    /**
     * Update a student's name, email and (optionally) password.
     */
    public function update(Request $request, User $siswa): RedirectResponse
    {
        abort_unless($siswa->role === 'siswa', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($siswa->id)],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if (blank($validated['password'] ?? null)) {
            unset($validated['password']);
        }

        $siswa->update($validated);

        return redirect()->route('admin.siswa.index')->with('status', "Data siswa {$siswa->name} berhasil diperbarui.");
    }

    /**
     * Delete a student, their uploaded recordings and active sessions.
     */
    public function destroy(User $siswa): RedirectResponse
    {
        abort_unless($siswa->role === 'siswa', 404);

        // DB rows cascade on delete, but audio files on disk and sessions (no FK) do not.
        Storage::disk('public')->delete($siswa->recordings()->pluck('audio_path')->filter()->all());
        DB::table('sessions')->where('user_id', $siswa->id)->delete();
        $siswa->delete();

        return redirect()->route('admin.siswa.index')->with('status', "Siswa {$siswa->name} berhasil dihapus.");
    }
}
