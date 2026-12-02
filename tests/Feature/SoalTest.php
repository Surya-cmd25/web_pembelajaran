<?php

namespace Tests\Feature;

use App\Models\McqAttempt;
use App\Models\McqQuestion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SoalTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_does_not_reveal_correct_answers(): void
    {
        McqQuestion::factory()->count(3)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('soal'))->assertOk()->assertSee('3 soal');

        $response = $this->actingAs($user)->get(route('soal.kerjakan'))->assertOk();

        $response->assertSee('data-question-id');

        $questions = $response->viewData('questions');

        $this->assertCount(3, $questions);

        foreach ($questions as $question) {
            $this->assertArrayHasKey('id', $question);
            $this->assertArrayHasKey('question', $question);
            $this->assertArrayHasKey('options', $question);
            $this->assertArrayNotHasKey('correct_index', $question);
            $this->assertArrayNotHasKey('explanation', $question);
        }
    }

    public function test_index_shows_a_card_for_each_difficulty_level(): void
    {
        McqQuestion::factory()->count(2)->create();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('soal'))
            ->assertOk()
            ->assertSee('Soal Mudah')
            ->assertSee('Soal Sedang')
            ->assertSee('Soal Sulit');
    }

    public function test_student_starts_exam_on_the_selected_difficulty_level(): void
    {
        McqQuestion::factory()->difficulty('mudah')->count(2)->create();
        McqQuestion::factory()->difficulty('sulit')->create();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('soal.kerjakan', ['level' => 'mudah']))->assertOk();

        $this->assertCount(2, $response->viewData('questions'));
        $this->assertSame('mudah', $response->viewData('level'));
        $response->assertSee('Mudah');

        foreach ($response->viewData('questions') as $question) {
            $this->assertArrayNotHasKey('correct_index', $question);
        }
    }

    public function test_start_rejects_unknown_difficulty_level(): void
    {
        McqQuestion::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('soal.kerjakan', ['level' => 'jago']))
            ->assertRedirect(route('soal'))
            ->assertSessionHas('status');
    }

    public function test_start_redirects_when_the_level_has_no_questions(): void
    {
        McqQuestion::factory()->difficulty('mudah')->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('soal.kerjakan', ['level' => 'sulit']))
            ->assertRedirect(route('soal'))
            ->assertSessionHas('status', 'Belum ada soal pada level ini.');
    }

    public function test_submit_scores_only_questions_from_the_selected_level(): void
    {
        $mudah = McqQuestion::factory()->difficulty('mudah')->count(2)->create(['correct_index' => 0]);
        McqQuestion::factory()->difficulty('sulit')->create(['correct_index' => 0]);
        $user = User::factory()->create();

        $response = $this->actingAs($user)->postJson(route('soal.submit'), [
            'level' => 'mudah',
            'answers' => [$mudah[0]->id => 0, $mudah[1]->id => 0],
        ])->assertOk();

        $this->assertSame(2, $response->json('score'));
        $this->assertSame(2, $response->json('total'));
        $this->assertDatabaseHas('mcq_attempts', [
            'user_id' => $user->id,
            'score' => 2,
            'total' => 2,
            'difficulty' => 'mudah',
        ]);
    }

    public function test_submit_rejects_answers_belonging_to_another_level(): void
    {
        $mudah = McqQuestion::factory()->difficulty('mudah')->create(['correct_index' => 0]);
        $sulit = McqQuestion::factory()->difficulty('sulit')->create(['correct_index' => 0]);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'level' => 'mudah',
            'answers' => [$mudah->id => 0, $sulit->id => 0],
        ])->assertStatus(422);
    }

    public function test_submit_rejects_unknown_difficulty_level(): void
    {
        McqQuestion::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'level' => 'jago',
            'answers' => [],
        ])->assertUnprocessable();
    }

    public function test_submit_scores_answers_server_side(): void
    {
        $questions = McqQuestion::factory()->count(3)->create([
            'correct_index' => 0,
        ]);
        $user = User::factory()->create();

        $answers = [
            $questions[0]->id => 0,
            $questions[1]->id => 1,
            $questions[2]->id => 0,
        ];

        $response = $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => $answers,
        ])->assertOk();

        $this->assertSame(2, $response->json('score'));
        $this->assertSame(3, $response->json('total'));
        $byId = collect($response->json('results'))->keyBy('question_id');
        $this->assertTrue($byId[$questions[0]->id]['is_correct']);
        $this->assertFalse($byId[$questions[1]->id]['is_correct']);
        $this->assertNotNull($byId[$questions[1]->id]['explanation']);
        $this->assertNotNull($response->json('redirect'));

        $this->assertDatabaseHas('mcq_attempts', [
            'user_id' => $user->id,
            'score' => 2,
            'total' => 3,
        ]);

        $this->assertTrue($user->fresh()->hasCompleted('soal'));
    }

    public function test_out_of_range_index_scores_as_unanswered(): void
    {
        $question = McqQuestion::factory()->create(['correct_index' => 0]);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [$question->id => 9],
        ])->assertOk()->assertJson(['score' => 0, 'grade' => 0]);

        $this->assertNull(McqAttempt::firstOrFail()->review[0]['chosen_index']);
    }

    public function test_submit_rejects_unknown_question_ids(): void
    {
        McqQuestion::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [999999 => 0],
        ])->assertStatus(422);
    }

    public function test_attempt_is_recorded(): void
    {
        $question = McqQuestion::factory()->create(['correct_index' => 2]);
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [$question->id => 2],
        ])->assertOk();

        $this->assertSame(1, McqAttempt::where('user_id', $user->id)->count());
    }

    public function test_unanswered_questions_count_as_wrong_and_review_is_stored(): void
    {
        $questions = McqQuestion::factory()->count(3)->create(['correct_index' => 1]);
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('soal.kerjakan'))->assertOk();

        $response = $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [$questions[0]->id => 1],
        ])->assertOk();

        $this->assertSame(1, $response->json('score'));
        $this->assertSame(3, $response->json('total'));

        $attempt = McqAttempt::where('user_id', $user->id)->firstOrFail();
        $this->assertCount(3, $attempt->review);
        $unanswered = collect($attempt->review)->where('question_id', $questions[1]->id)->first();
        $this->assertNull($unanswered['chosen_index']);
        $this->assertNotNull($attempt->duration_seconds);

        $this->actingAs($user)->get(route('soal.hasil', $attempt))
            ->assertOk()
            ->assertSee('Pembahasan')
            ->assertSee('Tidak dijawab');
    }

    public function test_student_cannot_open_someone_elses_result(): void
    {
        $attempt = McqAttempt::factory()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('soal.hasil', $attempt))
            ->assertNotFound();
    }

    public function test_essay_is_shown_as_textarea_and_stays_pending_until_graded(): void
    {
        $user = User::factory()->create();
        $pg = McqQuestion::factory()->create(['sort_order' => 1, 'correct_index' => 0]);
        $essay = McqQuestion::factory()->essay()->create(['sort_order' => 2, 'explanation' => 'Kunci esai']);

        $this->actingAs($user)->get(route('soal.kerjakan'))
            ->assertOk()
            ->assertSee('name="answers['.$essay->id.']"', false)
            ->assertDontSee('Kunci esai');

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [$pg->id => 0, $essay->id => 'Norma menjaga ketertiban.'],
        ])->assertOk()->assertJson(['score' => 1, 'total' => 2, 'grade' => null]);

        $attempt = McqAttempt::firstOrFail();
        $this->assertTrue($attempt->isPending());
        $this->assertSame('Norma menjaga ketertiban.', $attempt->review[1]['answer_text']);

        $this->actingAs($user)->get(route('soal.hasil', $attempt))
            ->assertOk()
            ->assertSee('Menunggu dinilai')
            ->assertSee('Kunci esai');
    }

    public function test_blank_essay_scores_zero_without_teacher_review(): void
    {
        $user = User::factory()->create();
        $pg = McqQuestion::factory()->create(['sort_order' => 1, 'correct_index' => 0]);
        McqQuestion::factory()->essay()->create(['sort_order' => 2]);

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [$pg->id => 0],
        ])->assertOk()->assertJson(['grade' => 50]);
    }

    public function test_text_sent_for_multiple_choice_counts_as_unanswered(): void
    {
        $user = User::factory()->create();
        $pg = McqQuestion::factory()->create();

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [$pg->id => 'jawaban teks'],
        ])->assertOk()->assertJson(['score' => 0]);
    }

    public function test_reload_continues_the_exam_with_the_remaining_time(): void
    {
        $user = User::factory()->create();
        McqQuestion::factory()->create();

        $this->travelTo(now());
        $this->actingAs($user)->get(route('soal.kerjakan'))->assertViewHas('remainingSeconds', 15 * 60);

        $this->travel(5)->minutes();
        $this->actingAs($user)->get(route('soal.kerjakan'))->assertViewHas('remainingSeconds', 10 * 60);

        // Once the time is up, opening the page starts a fresh exam.
        $this->travel(11)->minutes();
        $this->actingAs($user)->get(route('soal.kerjakan'))->assertViewHas('remainingSeconds', 15 * 60);
    }

    public function test_question_hidden_or_switched_mid_exam_does_not_void_the_submission(): void
    {
        $user = User::factory()->create();
        $pg = McqQuestion::factory()->create(['sort_order' => 1, 'correct_index' => 1]);
        $essay = McqQuestion::factory()->essay()->create(['sort_order' => 2]);

        $this->actingAs($user)->get(route('soal.kerjakan'))->assertOk();

        // Teacher edits the bank while the student is working.
        $pg->update(['is_active' => false]);
        $essay->update(['type' => 'pg', 'options' => ['a', 'b', 'c', 'd'], 'correct_index' => 0]);
        McqQuestion::factory()->create(['sort_order' => 3]);

        $this->actingAs($user)->postJson(route('soal.submit'), [
            'answers' => [$pg->id => 1, $essay->id => 'Jawaban esai panjang'],
        ])->assertOk()->assertJson(['score' => 1, 'total' => 2]);
    }

    public function test_exams_of_two_levels_do_not_overwrite_each_other(): void
    {
        $user = User::factory()->create();
        $easy = McqQuestion::factory()->difficulty('mudah')->create(['correct_index' => 0]);
        $hard = McqQuestion::factory()->difficulty('sulit')->create(['correct_index' => 0]);

        $this->actingAs($user)->get(route('soal.kerjakan', ['level' => 'mudah']))->assertOk();
        $this->actingAs($user)->get(route('soal.kerjakan', ['level' => 'sulit']))->assertOk();

        $this->actingAs($user)->postJson(route('soal.submit'), ['level' => 'mudah', 'answers' => [$easy->id => 0]])
            ->assertOk()->assertJson(['score' => 1, 'total' => 1]);
        $this->actingAs($user)->postJson(route('soal.submit'), ['level' => 'sulit', 'answers' => [$hard->id => 0]])
            ->assertOk()->assertJson(['score' => 1, 'total' => 1]);
    }

    public function test_grade_averages_multiple_choice_and_essay_scores(): void
    {
        $this->assertNull(McqAttempt::gradeFor([['type' => 'pg', 'is_correct' => true], ['type' => 'esai', 'essay_score' => null]]));
        $this->assertSame(85, McqAttempt::gradeFor([['type' => 'pg', 'is_correct' => true], ['type' => 'esai', 'essay_score' => 70]]));
        $this->assertSame(50, McqAttempt::gradeFor([['is_correct' => true], ['is_correct' => false]]));
        $this->assertSame(0, McqAttempt::gradeFor([]));
    }

    public function test_question_text_renders_lists_with_their_own_markers(): void
    {
        $html = Blade::render('<x-formatted-text :text="$text" />', [
            'text' => "Perhatikan perilaku berikut:\n1. Antre di kasir\n2. Membuang sampah <b>sembarangan</b>\n\nBerikut alasannya:\n- disiplin\n- tertib\nManakah yang benar?",
        ]);

        $this->assertSame(1, substr_count($html, '<ol'));
        $this->assertSame(1, substr_count($html, '<ul'));
        $this->assertSame(4, substr_count($html, '<li'));
        $this->assertStringContainsString('2.', $html);
        $this->assertStringContainsString('Manakah yang benar?', $html);
        $this->assertStringContainsString('&lt;b&gt;sembarangan&lt;/b&gt;', $html);
    }

    public function test_plain_question_text_stays_a_paragraph(): void
    {
        $html = Blade::render('<x-formatted-text text="Apa itu norma?" />');

        $this->assertStringNotContainsString('<li', $html);
        $this->assertStringContainsString('<p>', $html);
    }

    public function test_question_image_is_shown_while_working_and_in_review(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('soal/foto.jpg', 'img');
        $user = User::factory()->create();
        $question = McqQuestion::factory()->create(['image_path' => 'soal/foto.jpg', 'correct_index' => 0]);

        $this->actingAs($user)->get(route('soal.kerjakan'))->assertOk()->assertSee('storage/soal/foto.jpg');

        $this->actingAs($user)->postJson(route('soal.submit'), ['answers' => [$question->id => 0]])->assertOk();

        $this->actingAs($user)->get(route('soal.hasil', McqAttempt::firstOrFail()))->assertOk()->assertSee('storage/soal/foto.jpg');

        Storage::disk('public')->delete('soal/foto.jpg');
        $this->actingAs($user)->get(route('soal.hasil', McqAttempt::firstOrFail()))->assertOk()->assertDontSee('storage/soal/foto.jpg');
    }
}
