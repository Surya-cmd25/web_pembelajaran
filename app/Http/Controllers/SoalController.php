<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\McqAttempt;
use App\Models\McqQuestion;
use App\Models\UserActivity;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SoalController extends Controller
{
    /**
     * Default working time in minutes when the teacher has not set one.
     */
    public const int DEFAULT_DURATION_MINUTES = 15;

    /**
     * Show the quiz card per difficulty level; the details open in a popup before the student starts.
     */
    public function index(Request $request): View
    {
        return view('soal', [
            'levels' => McqQuestion::DIFFICULTIES,
            'counts' => $this->questionCounts(),
            'durationMinutes' => self::durationMinutes(),
            'description' => AppSetting::read('mcq_description', 'Jawab soal situasi sosial seputar nilai dan norma, lalu periksa pembahasannya.'),
            'attempts' => $request->user()->mcqAttempts()->latest('created_at')->take(5)->get(),
        ]);
    }

    /**
     * Show the timed exam page without revealing the answers.
     *
     * The optional level query parameter narrows the exam to one difficulty level.
     */
    public function start(Request $request): View|RedirectResponse
    {
        $level = $request->query('level');

        if ($level !== null && (! is_string($level) || ! isset(McqQuestion::DIFFICULTIES[$level]))) {
            return redirect()->route('soal')->with('status', 'Level soal tidak tersedia.');
        }

        $key = self::examKey($level);
        $limit = self::durationMinutes() * 60;
        $exam = $request->session()->get($key);

        // A reload continues the running exam (same questions, same clock) instead of restarting the timer.
        if (! is_array($exam) || now()->timestamp - (int) $exam['started_at'] >= $limit) {
            $exam = [
                'started_at' => now()->timestamp,
                'ids' => McqQuestion::active()
                    ->when($level !== null, fn ($query) => $query->difficulty($level))
                    ->orderBy('sort_order')
                    ->orderBy('id')
                    ->pluck('id')
                    ->all(),
            ];
        }

        $questions = self::examQuestions($exam['ids'])
            ->map(fn (McqQuestion $question) => [
                'id' => $question->id,
                'type' => $question->type,
                'question' => $question->question,
                'image_path' => $question->image_path,
                'options' => $question->isEssay() ? [] : $question->options,
            ]);

        if ($questions->isEmpty()) {
            $request->session()->forget($key);

            return redirect()
                ->route('soal')
                ->with('status', $level !== null ? 'Belum ada soal pada level ini.' : 'Belum ada soal tersedia.');
        }

        $request->session()->put($key, $exam);

        return view('soal-kerjakan', [
            'questions' => $questions,
            'remainingSeconds' => max(0, $limit - (now()->timestamp - (int) $exam['started_at'])),
            'examStartedAt' => (int) $exam['started_at'],
            'level' => $level,
        ]);
    }

    /**
     * Score the submitted answers server-side and store the attempt.
     *
     * Unanswered questions (for example when the timer runs out) count as wrong.
     */
    public function submit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
            // Option index (multiple choice) or free text (essay); checked per question type below.
            'answers.*' => ['nullable', function (string $attribute, mixed $value, \Closure $fail) {
                if (! is_scalar($value) || mb_strlen((string) $value) > 5000) {
                    $fail('Jawaban esai maksimal 5000 karakter.');
                }
            }],
            'level' => ['nullable', 'string', Rule::in(array_keys(McqQuestion::DIFFICULTIES))],
        ]);

        $level = $validated['level'] ?? null;

        $answers = collect($validated['answers'] ?? [])
            ->map(fn ($value) => $value === null ? null : trim((string) $value))
            ->filter(fn ($value) => $value !== null && $value !== '');

        $exam = $request->session()->get(self::examKey($level));

        // Score what the student was shown, so a teacher editing or hiding a question mid-exam cannot void the work.
        $questions = is_array($exam)
            ? self::examQuestions($exam['ids'])->keyBy('id')
            : McqQuestion::active()
                ->when($level !== null, fn ($query) => $query->difficulty($level))
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get()
                ->keyBy('id');

        if ($answers->keys()->diff($questions->keys())->isNotEmpty()) {
            return response()->json([
                'message' => 'Jawaban tidak valid. Muat ulang halaman lalu coba lagi.',
            ], 422);
        }

        if ($questions->isEmpty()) {
            return response()->json(['message' => 'Belum ada soal tersedia.'], 422);
        }

        $review = [];
        $score = 0;

        foreach ($questions as $question) {
            if ($question->isEssay()) {
                $review[] = [
                    'type' => 'esai',
                    'question_id' => $question->id,
                    'question' => $question->question,
                    'image_path' => $question->image_path,
                    'answer_text' => $answers->get($question->id),
                    // Blank essays need no teacher review: they score 0 straight away.
                    'essay_score' => $answers->has($question->id) ? null : 0,
                    'explanation' => $question->explanation,
                ];

                continue;
            }

            // A non-index value (e.g. the question switched from essay to multiple choice) counts as unanswered.
            $value = $answers->get($question->id);
            $chosen = in_array($value, ['0', '1', '2', '3'], true) ? (int) $value : null;
            $isCorrect = $chosen === $question->correct_index;
            $score += $isCorrect ? 1 : 0;

            $review[] = [
                'type' => 'pg',
                'question_id' => $question->id,
                'question' => $question->question,
                'image_path' => $question->image_path,
                'options' => $question->options,
                'chosen_index' => $chosen,
                'correct_index' => $question->correct_index,
                'is_correct' => $isCorrect,
                'explanation' => $question->explanation,
            ];
        }

        $request->session()->forget(self::examKey($level));
        $duration = is_array($exam)
            ? min(max(now()->timestamp - (int) $exam['started_at'], 0), 65535)
            : null;

        $attempt = DB::transaction(function () use ($request, $answers, $score, $review, $duration, $level) {
            $attempt = McqAttempt::create([
                'user_id' => $request->user()->id,
                'score' => $score,
                'total' => count($review),
                'grade' => McqAttempt::gradeFor($review),
                'difficulty' => $level,
                'answers' => $answers->all(),
                'duration_seconds' => $duration,
                'review' => $review,
            ]);

            UserActivity::complete($request->user()->id, 'soal');

            return $attempt;
        });

        return response()->json([
            'score' => $score,
            'total' => count($review),
            'grade' => $attempt->grade,
            'results' => $review,
            'redirect' => route('soal.hasil', $attempt),
        ]);
    }

    /**
     * Show the score and the review of one attempt of the signed-in student.
     */
    public function result(Request $request, McqAttempt $attempt): View
    {
        abort_unless($attempt->user_id === $request->user()->id, 404);

        return view('soal-hasil', ['attempt' => $attempt]);
    }

    /**
     * Session key of the running exam; one per level so two open levels do not overwrite each other.
     */
    private static function examKey(?string $level): string
    {
        return 'mcq_exam.'.($level ?? 'semua');
    }

    /**
     * The exam's questions in the order they were shown; deleted ones drop out.
     *
     * @param  list<int>  $ids
     * @return Collection<int, McqQuestion>
     */
    private static function examQuestions(array $ids): Collection
    {
        $order = array_flip($ids);

        return McqQuestion::whereIn('id', $ids)->get()
            ->sortBy(fn (McqQuestion $question) => $order[$question->id])
            ->values();
    }

    /**
     * The working time of the quiz in minutes.
     */
    public static function durationMinutes(): int
    {
        return max(1, (int) AppSetting::read('mcq_duration_minutes', (string) self::DEFAULT_DURATION_MINUTES));
    }

    /**
     * Number of active questions available for every difficulty level.
     *
     * @return Collection<string, int>
     */
    private function questionCounts(): Collection
    {
        return McqQuestion::active()
            ->selectRaw('difficulty, COUNT(*) as total')
            ->groupBy('difficulty')
            ->get()
            ->pluck('total', 'difficulty');
    }
}
