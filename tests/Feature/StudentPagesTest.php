<?php

namespace Tests\Feature;

use App\Models\ConceptCard;
use App\Models\Materi;
use App\Models\Norm;
use App\Models\QuizPair;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_all_student_pages_render(): void
    {
        Materi::factory()->count(2)->create();
        ConceptCard::factory()->count(2)->create();
        Norm::factory()->count(4)->create();
        QuizPair::factory()->count(4)->create();

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('beranda'))->assertOk();
        $this->actingAs($user)->get(route('materi.index'))->assertOk();
        $this->actingAs($user)->get(route('materi.show', Materi::first()->slug))->assertOk();
        $this->actingAs($user)->get(route('setor-hafalan'))->assertOk();
        $this->actingAs($user)->get(route('galeri-norma'))->assertOk();
        $this->actingAs($user)->get(route('quiz'))->assertOk();
        $this->actingAs($user)->get(route('soal'))->assertOk();
        $this->actingAs($user)->get(route('puzzle'))->assertOk();
    }

    public function test_materi_show_returns_404_for_unknown_slug(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('materi.show', 'slug-tidak-ada'))->assertNotFound();
    }

    public function test_unpublished_materi_is_hidden_from_students(): void
    {
        $published = Materi::factory()->create(['title' => 'Materi Terbit']);
        Materi::factory()->draft()->create(['title' => 'Materi Draft']);

        $user = User::factory()->create();

        $this->actingAs($user)->get(route('materi.index'))
            ->assertOk()
            ->assertSee('Materi Terbit')
            ->assertDontSee('Materi Draft');
    }

    public function test_materi_body_from_the_form_keeps_paragraphs_and_lists(): void
    {
        // Browsers submit textareas with CRLF line breaks.
        $materi = Materi::factory()->create([
            'is_published' => true,
            'body' => "Jenis norma:\r\n1. Norma agama\r\n2. Norma hukum\r\n\r\nParagraf penutup.",
        ]);

        $html = $this->actingAs(User::factory()->create())
            ->get(route('materi.show', $materi->slug))
            ->assertOk()
            ->getContent();

        $this->assertStringContainsString('<ol', $html);
        $this->assertMatchesRegularExpression('/<p>\s*Jenis norma:\s*<\/p>/', $html);
        $this->assertMatchesRegularExpression('/<p>\s*Paragraf penutup.\s*<\/p>/', $html);
    }

    public function test_materi_body_renders_bold_and_italic_but_escapes_html(): void
    {
        $materi = Materi::factory()->create([
            'is_published' => true,
            'body' => "Norma **hukum** bersifat *memaksa*.\r\n- Sanksi **tegas**\r\n<script>alert(1)</script> [klik](javascript:alert(1))",
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('materi.show', $materi->slug))
            ->assertOk()
            ->assertSee('<strong>hukum</strong>', false)
            ->assertSee('<em>memaksa</em>', false)
            ->assertSee('<strong>tegas</strong>', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('javascript:', false);
    }

    public function test_materi_form_has_bold_and_italic_toolbar(): void
    {
        $this->actingAs(User::factory()->guru()->create())
            ->get(route('admin.materi.create'))
            ->assertOk()
            ->assertSee('data-format="**"', false)
            ->assertSee('data-format="*"', false);
    }
}
