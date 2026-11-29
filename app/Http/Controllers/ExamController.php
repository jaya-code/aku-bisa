<?php

namespace App\Http\Controllers;

use App\Models\ExamAttempt;
use App\Models\Question;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ExamController extends Controller
{
    public function home(): View
    {
        $bankCounts = Question::query()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        return view('exam.home', [
            'sections' => Question::SECTIONS,
            'bankCounts' => $bankCounts,
            'duration' => ExamAttempt::DURATION_MINUTES,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'participant_name' => ['required', 'string', 'max:100'],
            'agree' => ['accepted'],
        ], [
            'participant_name.required' => 'Nama peserta wajib diisi.',
            'agree.accepted' => 'Anda harus menyetujui tata tertib ujian.',
        ]);

        $questionIds = collect(Question::SECTIONS)
            ->flatMap(fn (array $section, string $category) => Question::query()
                ->where('category', $category)
                ->inRandomOrder()
                ->limit($section['count'])
                ->pluck('id'))
            ->values()
            ->all();

        $attempt = ExamAttempt::create([
            'uuid' => (string) Str::uuid(),
            'participant_name' => $validated['participant_name'],
            'question_ids' => $questionIds,
            'answers' => [],
            'flags' => [],
            'started_at' => now(),
            'deadline_at' => now()->addMinutes(ExamAttempt::DURATION_MINUTES),
        ]);

        return to_route('exam.show', $attempt);
    }

    public function show(ExamAttempt $attempt): View|RedirectResponse
    {
        if ($attempt->isFinished()) {
            return to_route('exam.result', $attempt);
        }

        if ($attempt->isExpired()) {
            $attempt->finish();

            return to_route('exam.result', $attempt);
        }

        $questions = $attempt->orderedQuestions()->map(fn (Question $question): array => [
            'id' => $question->id,
            'category' => $question->category,
            'body' => $question->body,
            'figure' => $question->figure,
            'options' => $question->options,
        ]);

        return view('exam.show', [
            'attempt' => $attempt,
            'questions' => $questions,
            'remainingSeconds' => max(0, (int) now()->diffInSeconds($attempt->deadline_at, false)),
        ]);
    }

    public function answer(Request $request, ExamAttempt $attempt): JsonResponse
    {
        if ($attempt->isFinished() || $attempt->isExpired()) {
            return response()->json(['message' => 'Waktu ujian telah habis.'], 409);
        }

        $validated = $request->validate([
            'question_id' => ['required', 'integer'],
            'option' => ['nullable', 'integer', 'between:0,4'],
            'flagged' => ['required', 'boolean'],
        ]);

        abort_unless(in_array($validated['question_id'], $attempt->question_ids, true), 422);

        $answers = $attempt->answers ?? [];
        $flags = $attempt->flags ?? [];
        $questionId = $validated['question_id'];

        if ($validated['option'] === null) {
            unset($answers[$questionId]);
        } else {
            $answers[$questionId] = $validated['option'];
        }

        $flags = array_values(array_diff($flags, [$questionId]));
        if ($validated['flagged']) {
            $flags[] = $questionId;
        }

        $attempt->update(['answers' => $answers, 'flags' => $flags]);

        return response()->json(['saved' => true]);
    }

    public function finish(ExamAttempt $attempt): RedirectResponse
    {
        if (! $attempt->isFinished()) {
            $attempt->finish();
        }

        return to_route('exam.result', $attempt);
    }

    public function result(ExamAttempt $attempt): View|RedirectResponse
    {
        if (! $attempt->isFinished()) {
            return to_route('exam.show', $attempt);
        }

        return view('exam.result', [
            'attempt' => $attempt,
            'questions' => $attempt->orderedQuestions(),
            'answers' => $attempt->answers ?? [],
            'sections' => Question::SECTIONS,
        ]);
    }
}
