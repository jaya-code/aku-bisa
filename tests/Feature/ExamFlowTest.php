<?php

namespace Tests\Feature;

use App\Models\ExamAttempt;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(QuestionSeeder::class);
    }

    public function test_starting_an_exam_draws_110_questions_in_section_order(): void
    {
        $this->post(route('exam.start'), ['participant_name' => 'Budi', 'agree' => '1'])->assertRedirect();

        $attempt = ExamAttempt::firstOrFail();
        $categories = $attempt->orderedQuestions()->pluck('category');

        $this->assertCount(110, $categories);
        $this->assertSame(30, $categories->take(30)->filter(fn ($c) => $c === 'twk')->count());
        $this->assertSame(35, $categories->slice(30, 35)->filter(fn ($c) => $c === 'tiu')->count());
        $this->assertSame(45, $categories->slice(65)->filter(fn ($c) => $c === 'tkp')->count());
    }

    public function test_exam_requires_name_and_agreement(): void
    {
        $this->post(route('exam.start'), [])->assertSessionHasErrors(['participant_name', 'agree']);
    }

    public function test_perfect_answers_score_the_maximum_and_pass(): void
    {
        $this->post(route('exam.start'), ['participant_name' => 'Sari', 'agree' => '1']);
        $attempt = ExamAttempt::firstOrFail();

        foreach ($attempt->orderedQuestions() as $question) {
            $best = array_search(max($question->scores), $question->scores, true);
            $this->postJson(route('exam.answer', $attempt), [
                'question_id' => $question->id, 'option' => $best, 'flagged' => false,
            ])->assertOk();
        }

        $this->post(route('exam.finish', $attempt))->assertRedirect(route('exam.result', $attempt));
        $attempt->refresh();

        $this->assertSame([150, 175, 225], [$attempt->twk_score, $attempt->tiu_score, $attempt->tkp_score]);
        $this->assertTrue($attempt->hasPassed());
        $this->get(route('exam.result', $attempt))->assertOk()->assertSee('MEMENUHI');
    }

    public function test_answers_are_rejected_after_the_deadline(): void
    {
        $this->post(route('exam.start'), ['participant_name' => 'Tono', 'agree' => '1']);
        $attempt = ExamAttempt::firstOrFail();
        $this->travel(101)->minutes();

        $this->postJson(route('exam.answer', $attempt), [
            'question_id' => $attempt->question_ids[0], 'option' => 0, 'flagged' => false,
        ])->assertStatus(409);

        $this->get(route('exam.show', $attempt))->assertRedirect(route('exam.result', $attempt));
    }
}
