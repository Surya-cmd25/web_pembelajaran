<?php

namespace Tests\Feature;

use App\Models\ConceptCard;
use App\Models\Materi;
use App\Models\McqAttempt;
use App\Models\McqQuestion;
use App\Models\Norm;
use App\Models\QuizPair;
use App\Models\Recording;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function guru(): User
    {
        return User::factory()->guru()->create();
    }

    public function test_dashboard_shows_stats(): void
    {
        Materi::factory()->count(2)->create();
        User::factory()->count(3)->create();

        $this->actingAs($this->guru())->get(route('admin.dashboard'))->assertOk();
    }

    public function test_guru_can_create_materi(): void
    {
        $this->actingAs($this->guru())->post(route('admin.materi.store'), [
            'title' => 'Materi Baru',
            'slug' => 'materi-baru',
            'summary' => 'Ringkasan materi baru.',
            'body' => 'Paragraf pertama.'."\n\n".'Paragraf kedua.',
            'quote' => 'Kutipan pembelajaran.',
            'sort_order' => 9,
            'is_published' => '1',
        ])->assertRedirect(route('admin.materi.index'));

        $this->assertDatabaseHas('materis', [
            'slug' => 'materi-baru',
            'title' => 'Materi Baru',
            'is_published' => true,
        ]);
    }

    public function test_guru_can_update_materi(): void
    {
        $materi = Materi::factory()->create();

        $this->actingAs($this->guru())->put(route('admin.materi.update', $materi), [
            'title' => 'Judul Diubah',
            'slug' => $materi->slug,
            'summary' => 'Ringkasan baru.',
            'body' => 'Isi baru.',
            'quote' => 'Kutipan baru.',
            'sort_order' => $materi->sort_order,
            'is_published' => '1',
        ])->assertRedirect(route('admin.materi.index'));

        $this->assertSame('Judul Diubah', $materi->fresh()->title);
    }

    public function test_guru_can_delete_materi(): void
    {
        $materi = Materi::factory()->create();

        $this->actingAs($this->guru())->delete(route('admin.materi.destroy', $materi))
            ->assertRedirect(route('admin.materi.index'));

        $this->assertDatabaseMissing('materis', ['id' => $materi->id]);
    }

    public function test_guru_can_upload_materi_audio(): void
    {
        Storage::fake('public');
        $materi = Materi::factory()->create(['audio_path' => null]);
        $file = UploadedFile::fake()->create('narasi.mp3', 500, 'audio/mpeg');

        $this->actingAs($this->guru())->post(route('admin.materi.audio', $materi), [
            'audio' => $file,
        ])->assertRedirect();

        $this->assertNotNull($materi->fresh()->audio_path);
    }

    public function test_guru_can_create_concept_card(): void
    {
        $this->actingAs($this->guru())->post(route('admin.kartu-hafalan.store'), [
            'name' => 'Kartu Baru',
            'front_text' => 'Pertanyaan konsep baru?',
            'back_text' => 'Jawaban konsep baru.',
            'icon' => 'star',
            'color' => 'blue',
            'sort_order' => 12,
        ])->assertRedirect(route('admin.kartu-hafalan.index'));

        $this->assertDatabaseHas('concept_cards', ['name' => 'Kartu Baru']);
    }

    public function test_guru_can_create_norm(): void
    {
        $this->actingAs($this->guru())->post(route('admin.norma.store'), [
            'slug' => 'norma-uji',
            'name' => 'Norma Uji',
            'description' => 'Deskripsi norma uji.',
            'examples' => ['Contoh satu', 'Contoh dua'],
            'sanctions' => ['Sanksi satu', 'Sanksi dua'],
            'color' => 'blue',
        ])->assertRedirect(route('admin.norma.index'));

        $this->assertDatabaseHas('norms', ['slug' => 'norma-uji']);
    }

    public function test_guru_can_create_quiz_pair(): void
    {
        $this->actingAs($this->guru())->post(route('admin.pasangan-quiz.store'), [
            'situation' => 'Situasi uji pasangan quiz.',
            'correct_norm' => 'hukum',
            'explanation' => 'Karena melanggar peraturan.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.pasangan-quiz.index'));

        $this->assertDatabaseHas('quiz_pairs', [
            'situation' => 'Situasi uji pasangan quiz.',
            'correct_norm' => 'hukum',
        ]);
    }

    public function test_guru_cannot_create_quiz_pair_with_invalid_norm(): void
    {
        $this->actingAs($this->guru())->post(route('admin.pasangan-quiz.store'), [
            'situation' => 'Situasi tidak valid.',
            'correct_norm' => 'norma-ngawur',
        ])->assertSessionHasErrors('correct_norm');
    }

    public function test_guru_can_create_mcq(): void
    {
        $this->actingAs($this->guru())->post(route('admin.soal-pilihan-ganda.store'), [
            'question' => 'Soal uji pilihan ganda?',
            'difficulty' => 'sulit',
            'options' => ['A1', 'A2', 'A3', 'A4'],
            'correct_index' => 2,
            'explanation' => 'Karena itu jawabannya.',
            'sort_order' => 11,
            'is_active' => '1',
        ])->assertRedirect(route('admin.soal-pilihan-ganda.index'));

        $this->assertDatabaseHas('mcq_questions', [
            'question' => 'Soal uji pilihan ganda?',
            'difficulty' => 'sulit',
            'correct_index' => 2,
        ]);
    }

    public function test_guru_cannot_create_mcq_with_unknown_difficulty(): void
    {
        $this->actingAs($this->guru())->post(route('admin.soal-pilihan-ganda.store'), [
            'question' => 'Soal dengan level ngawur?',
            'difficulty' => 'expert',
            'options' => ['A1', 'A2', 'A3', 'A4'],
            'correct_index' => 1,
            'sort_order' => 1,
        ])->assertSessionHasErrors('difficulty');
    }

    public function test_guru_can_filter_questions_by_difficulty(): void
    {
        McqQuestion::factory()->create(['question' => 'Soal mudah sekali?', 'difficulty' => 'mudah']);
        McqQuestion::factory()->create(['question' => 'Soal sulit sekali?', 'difficulty' => 'sulit']);

        $guru = $this->guru();

        $this->actingAs($guru)->get(route('admin.soal-pilihan-ganda.index', ['level' => 'mudah']))
            ->assertOk()
            ->assertSee('Soal mudah sekali?')
            ->assertDontSee('Soal sulit sekali?');

        $this->actingAs($guru)->get(route('admin.soal-pilihan-ganda.index'))
            ->assertOk()
            ->assertSee('Soal mudah sekali?')
            ->assertSee('Soal sulit sekali?');
    }

    public function test_guru_can_review_recording(): void
    {
        $recording = Recording::factory()->create();

        $this->actingAs($this->guru())->patch(route('admin.hafalan.update', $recording), [
            'status' => 'diterima',
            'feedback' => 'Penjelasan sudah jelas!',
        ])->assertRedirect();

        $fresh = $recording->fresh();
        $this->assertSame('diterima', $fresh->status);
        $this->assertNotNull($fresh->reviewed_at);
    }

    public function test_guru_recording_review_rejects_invalid_status(): void
    {
        $recording = Recording::factory()->create();

        $this->actingAs($this->guru())->patch(route('admin.hafalan.update', $recording), [
            'status' => 'ngawur',
        ])->assertSessionHasErrors('status');
    }

    public function test_admin_index_pages_render(): void
    {
        ConceptCard::factory()->create();
        Norm::factory()->create();
        QuizPair::factory()->create();
        McqQuestion::factory()->create();
        Recording::factory()->create();
        User::factory()->create();

        $guru = $this->guru();

        $this->actingAs($guru)->get(route('admin.materi.index'))->assertOk();
        $this->actingAs($guru)->get(route('admin.kartu-hafalan.index'))->assertOk();
        $this->actingAs($guru)->get(route('admin.norma.index'))->assertOk();
        $this->actingAs($guru)->get(route('admin.pasangan-quiz.index'))->assertOk();
        $this->actingAs($guru)->get(route('admin.soal-pilihan-ganda.index'))->assertOk();
        $this->actingAs($guru)->get(route('admin.hafalan.index'))->assertOk();
        $this->actingAs($guru)->get(route('admin.siswa.index'))->assertOk();
        $this->actingAs($guru)->get(route('admin.materi.create'))->assertOk();
    }

    public function test_guru_can_update_student_and_reset_password(): void
    {
        $student = User::factory()->create();

        $this->actingAs($this->guru())->get(route('admin.siswa.edit', $student))->assertOk();

        $this->actingAs($this->guru())->put(route('admin.siswa.update', $student), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'password' => '',
            'password_confirmation' => '',
        ])->assertRedirect(route('admin.siswa.index'));

        $oldHash = $student->fresh()->password;
        $this->assertSame('Nama Baru', $student->fresh()->name);
        $this->assertSame('baru@example.com', $student->fresh()->email);

        $this->actingAs($this->guru())->put(route('admin.siswa.update', $student), [
            'name' => 'Nama Baru',
            'email' => 'baru@example.com',
            'password' => 'rahasia-baru-123',
            'password_confirmation' => 'rahasia-baru-123',
        ])->assertRedirect(route('admin.siswa.index'));

        $this->assertNotSame($oldHash, $student->fresh()->password);
    }

    public function test_guru_can_delete_student_with_recording_files(): void
    {
        Storage::fake('public');
        $student = User::factory()->create();
        Storage::disk('public')->put('audio/hafalan/x.webm', 'audio');
        Recording::factory()->create(['user_id' => $student->id, 'audio_path' => 'audio/hafalan/x.webm']);

        $this->actingAs($this->guru())->delete(route('admin.siswa.destroy', $student))
            ->assertRedirect(route('admin.siswa.index'));

        $this->assertModelMissing($student);
        $this->assertSame(0, Recording::where('user_id', $student->id)->count());
        Storage::disk('public')->assertMissing('audio/hafalan/x.webm');
    }

    public function test_student_routes_reject_guru_accounts_and_students(): void
    {
        $otherGuru = User::factory()->guru()->create();

        $this->actingAs($this->guru())->delete(route('admin.siswa.destroy', $otherGuru))->assertNotFound();
        $this->assertModelExists($otherGuru);

        $student = User::factory()->create();
        $this->actingAs($student)->delete(route('admin.siswa.destroy', User::factory()->create()))->assertForbidden();
    }

    public function test_guru_can_create_essay_question_without_options(): void
    {
        $this->actingAs($this->guru())->post(route('admin.soal-pilihan-ganda.store'), [
            'question' => 'Jelaskan fungsi norma sosial!',
            'type' => 'esai',
            'difficulty' => 'sedang',
            'explanation' => 'Mengatur perilaku.',
            'sort_order' => 1,
            'is_active' => '1',
        ])->assertRedirect(route('admin.soal-pilihan-ganda.index'));

        $question = McqQuestion::firstOrFail();
        $this->assertTrue($question->isEssay());
        $this->assertNull($question->options);
        $this->assertNull($question->correct_index);

        $this->actingAs($this->guru())->get(route('admin.soal-pilihan-ganda.index'))->assertOk()->assertSee('Esai');
        $this->actingAs($this->guru())->get(route('admin.soal-pilihan-ganda.edit', $question))->assertOk();
    }

    public function test_switching_question_to_essay_clears_options(): void
    {
        $question = McqQuestion::factory()->create();

        $this->actingAs($this->guru())->put(route('admin.soal-pilihan-ganda.update', $question), [
            'question' => 'Sekarang esai?',
            'type' => 'esai',
            'difficulty' => 'mudah',
            'sort_order' => 1,
        ])->assertRedirect();

        $this->assertNull($question->fresh()->options);
        $this->assertSame('esai', $question->fresh()->type);
    }

    public function test_guru_grades_essay_and_final_grade_is_computed(): void
    {
        $attempt = McqAttempt::factory()->create([
            'score' => 1,
            'total' => 2,
            'grade' => null,
            'review' => [
                ['type' => 'pg', 'question' => 'PG?', 'options' => ['a', 'b', 'c', 'd'], 'chosen_index' => 0, 'correct_index' => 0, 'is_correct' => true],
                ['type' => 'esai', 'question' => 'Esai?', 'answer_text' => 'Jawaban siswa', 'essay_score' => null],
            ],
        ]);

        $this->actingAs($this->guru())->get(route('admin.soal-pilihan-ganda.hasil'))->assertOk()->assertSee('Perlu dinilai');
        $this->actingAs($this->guru())->get(route('admin.soal-pilihan-ganda.hasil.show', $attempt))
            ->assertOk()
            ->assertSee('Jawaban siswa')
            ->assertSee('name="essay_scores[1]"', false);

        $this->actingAs($this->guru())->patch(route('admin.soal-pilihan-ganda.hasil.nilai', $attempt), [
            'essay_scores' => [1 => 101],
        ])->assertSessionHasErrors('essay_scores.1');

        $this->actingAs($this->guru())->patch(route('admin.soal-pilihan-ganda.hasil.nilai', $attempt), [
            'essay_scores' => [0 => 0, 1 => 60],
        ])->assertRedirect();

        $attempt->refresh();
        $this->assertSame(80, $attempt->grade);
        $this->assertTrue($attempt->review[0]['is_correct']);
        $this->assertSame(60, $attempt->review[1]['essay_score']);
    }

    public function test_student_cannot_grade_essays(): void
    {
        $attempt = McqAttempt::factory()->create();

        $this->actingAs(User::factory()->create())
            ->patch(route('admin.soal-pilihan-ganda.hasil.nilai', $attempt), ['essay_scores' => [0 => 100]])
            ->assertForbidden();
    }

    public function test_guru_can_upload_replace_and_remove_question_image(): void
    {
        Storage::fake('public');
        $payload = [
            'question' => 'Perhatikan gambar berikut!',
            'type' => 'esai',
            'difficulty' => 'sedang',
            'sort_order' => 1,
        ];

        $this->actingAs($this->guru())->post(route('admin.soal-pilihan-ganda.store'), $payload + [
            'image' => UploadedFile::fake()->image('soal.jpg'),
        ])->assertRedirect(route('admin.soal-pilihan-ganda.index'));

        $question = McqQuestion::firstOrFail();
        $first = $question->image_path;
        Storage::disk('public')->assertExists($first);

        $this->actingAs($this->guru())->put(route('admin.soal-pilihan-ganda.update', $question), $payload + [
            'image' => UploadedFile::fake()->image('baru.png'),
        ])->assertRedirect();

        $second = $question->fresh()->image_path;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->actingAs($this->guru())->put(route('admin.soal-pilihan-ganda.update', $question), $payload + [
            'remove_image' => '1',
        ])->assertRedirect();

        $this->assertNull($question->fresh()->image_path);
        Storage::disk('public')->assertMissing($second);
    }

    public function test_question_image_must_be_a_small_picture(): void
    {
        Storage::fake('public');

        $this->actingAs($this->guru())->post(route('admin.soal-pilihan-ganda.store'), [
            'question' => 'Soal?',
            'type' => 'esai',
            'difficulty' => 'sedang',
            'sort_order' => 1,
            'image' => UploadedFile::fake()->create('virus.pdf', 10, 'application/pdf'),
        ])->assertSessionHasErrors('image');

        $this->actingAs($this->guru())->post(route('admin.soal-pilihan-ganda.store'), [
            'question' => 'Soal?',
            'type' => 'esai',
            'difficulty' => 'sedang',
            'sort_order' => 1,
            'image' => UploadedFile::fake()->image('besar.jpg')->size(4000),
        ])->assertSessionHasErrors('image');
    }

    public function test_deleting_question_removes_its_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('soal/x.jpg', 'img');
        $question = McqQuestion::factory()->create(['image_path' => 'soal/x.jpg']);

        $this->actingAs($this->guru())->delete(route('admin.soal-pilihan-ganda.destroy', $question))->assertRedirect();

        Storage::disk('public')->assertMissing('soal/x.jpg');
    }

    private function pendingEssayAttempt(string $answer): McqAttempt
    {
        return McqAttempt::factory()->create([
            'score' => 1,
            'total' => 2,
            'grade' => null,
            'review' => [
                ['type' => 'pg', 'question' => 'PG?', 'options' => ['a', 'b', 'c', 'd'], 'chosen_index' => 0, 'correct_index' => 0, 'is_correct' => true],
                ['type' => 'esai', 'question' => 'Jelaskan norma!', 'answer_text' => $answer, 'essay_score' => null, 'explanation' => 'Kunci uji'],
            ],
        ]);
    }

    public function test_essay_queue_lists_only_ungraded_attempts(): void
    {
        $pending = $this->pendingEssayAttempt('JAWABAN-MENUNGGU');
        McqAttempt::factory()->create(['grade' => 80, 'review' => [['type' => 'esai', 'question' => 'Q', 'answer_text' => 'JAWABAN-SUDAH', 'essay_score' => 80]]]);

        $this->actingAs($this->guru())->get(route('admin.penilaian-esai'))
            ->assertOk()
            ->assertSee('JAWABAN-MENUNGGU')
            ->assertSee('Kunci uji')
            ->assertDontSee('JAWABAN-SUDAH')
            ->assertSee('name="essay_scores[1]"', false)
            ->assertSee(route('admin.soal-pilihan-ganda.hasil.nilai', $pending), false);

        $this->actingAs($this->guru())->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('1 pengerjaan menunggu penilaian esai');
    }

    public function test_grading_from_queue_returns_to_queue_and_clears_it(): void
    {
        $attempt = $this->pendingEssayAttempt('Jawaban siswa');

        $this->actingAs($this->guru())
            ->from(route('admin.penilaian-esai'))
            ->patch(route('admin.soal-pilihan-ganda.hasil.nilai', $attempt), ['attempt_id' => $attempt->id, 'essay_scores' => [1 => 50]])
            ->assertRedirect(route('admin.penilaian-esai'));

        $this->assertSame(75, $attempt->fresh()->grade);

        $this->actingAs($this->guru())->get(route('admin.penilaian-esai'))
            ->assertOk()
            ->assertSee('Semua esai sudah dinilai')
            ->assertDontSee('Jawaban siswa');
    }

    public function test_student_cannot_open_essay_queue(): void
    {
        $this->actingAs(User::factory()->create())->get(route('admin.penilaian-esai'))->assertForbidden();
    }
}
