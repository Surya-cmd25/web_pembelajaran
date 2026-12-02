<?php

namespace App\Models;

use Database\Factories\McqAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'score', 'total', 'grade', 'difficulty', 'answers', 'duration_seconds', 'review'])]
class McqAttempt extends Model
{
    /** @use HasFactory<McqAttemptFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'total' => 'integer',
            'grade' => 'integer',
            'answers' => 'array',
            'review' => 'array',
        ];
    }

    /**
     * Get the student who made this attempt.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Final 0-100 grade for a review: the average over all questions, where a correct
     * multiple-choice answer counts 100 and an essay counts the teacher's score.
     * Null while any essay is still ungraded.
     *
     * @param  array<int, array<string, mixed>>  $review
     */
    public static function gradeFor(array $review): ?int
    {
        if ($review === []) {
            return 0;
        }

        $points = 0;

        foreach ($review as $item) {
            if (($item['type'] ?? 'pg') === 'esai') {
                if (! isset($item['essay_score'])) {
                    return null;
                }
                $points += (int) $item['essay_score'];
            } else {
                $points += ! empty($item['is_correct']) ? 100 : 0;
            }
        }

        return (int) round($points / count($review));
    }

    /**
     * Whether essay answers in this attempt still wait for the teacher's score.
     */
    public function isPending(): bool
    {
        return $this->grade === null;
    }

    /**
     * Number of multiple-choice questions in this attempt (older attempts had only those).
     */
    public function mcqTotal(): int
    {
        if (! is_array($this->review)) {
            return $this->total;
        }

        return count(array_filter($this->review, fn ($item) => ($item['type'] ?? 'pg') === 'pg'));
    }

    /**
     * Number of essay questions in this attempt.
     */
    public function essayTotal(): int
    {
        return $this->total - $this->mcqTotal();
    }
}
