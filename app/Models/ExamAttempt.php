<?php

namespace App\Models;

use Database\Factories\ExamAttemptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

#[Fillable(['uuid', 'participant_name', 'question_ids', 'answers', 'flags', 'twk_score', 'tiu_score', 'tkp_score', 'started_at', 'deadline_at', 'finished_at'])]
class ExamAttempt extends Model
{
    /** @use HasFactory<ExamAttemptFactory> */
    use HasFactory;

    /** Exam duration in minutes (SKD CAT BKN). */
    public const DURATION_MINUTES = 100;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'question_ids' => 'array',
            'answers' => 'array',
            'flags' => 'array',
            'started_at' => 'datetime',
            'deadline_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    public function isFinished(): bool
    {
        return $this->finished_at !== null;
    }

    public function isExpired(): bool
    {
        return now()->greaterThanOrEqualTo($this->deadline_at);
    }

    /**
     * Questions of this attempt in exam order.
     *
     * @return Collection<int, Question>
     */
    public function orderedQuestions(): Collection
    {
        $questions = Question::query()->whereIn('id', $this->question_ids)->get()->keyBy('id');

        return collect($this->question_ids)
            ->filter(fn (int $id): bool => $questions->has($id))
            ->map(fn (int $id): Question => $questions[$id])
            ->values();
    }

    public function totalScore(): int
    {
        return (int) $this->twk_score + (int) $this->tiu_score + (int) $this->tkp_score;
    }

    public function hasPassed(): bool
    {
        return $this->twk_score >= Question::SECTIONS['twk']['passing']
            && $this->tiu_score >= Question::SECTIONS['tiu']['passing']
            && $this->tkp_score >= Question::SECTIONS['tkp']['passing'];
    }

    /**
     * Compute section scores from the saved answers and mark the attempt finished.
     */
    public function finish(): void
    {
        $answers = $this->answers ?? [];
        $totals = ['twk' => 0, 'tiu' => 0, 'tkp' => 0];

        foreach ($this->orderedQuestions() as $question) {
            $chosen = $answers[$question->id] ?? null;
            $totals[$question->category] += $question->scoreFor($chosen === null ? null : (int) $chosen);
        }

        $this->update([
            'twk_score' => $totals['twk'],
            'tiu_score' => $totals['tiu'],
            'tkp_score' => $totals['tkp'],
            'finished_at' => now(),
        ]);
    }
}
