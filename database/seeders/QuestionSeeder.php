<?php

namespace Database\Seeders;

use App\Models\Question;
use Illuminate\Database\Seeder;

class QuestionSeeder extends Seeder
{
    /** @var array<string, true> */
    private array $seenBodies = [];

    /**
     * Seed the CPNS question bank (TWK, TIU, TKP).
     */
    public function run(): void
    {
        Question::query()->delete();
        mt_srand(2026);

        foreach (['twk', 'tiu'] as $category) {
            foreach (require __DIR__."/data/{$category}.php" as [$subcategory, $body, $options, $answer, $explanation]) {
                $this->storeChoice($category, $subcategory, $body, $options, $answer, $explanation);
            }
        }

        foreach (require __DIR__.'/data/tkp.php' as [$subcategory, $body, $options, $scores, $explanation]) {
            $this->store('tkp', $subcategory, $body, $options, $scores, $explanation);
        }

        $generator = new QuestionGenerator;
        $generated = [
            ...$generator->fromFacts(require __DIR__.'/data/facts.php'),
            ...$generator->numberSeries(200),
            ...$generator->letterSeries(80),
            ...$generator->arithmetic(200),
            ...$generator->wordProblems(200),
        ];

        foreach ($generated as [$category, $subcategory, $body, $options, $answer, $explanation]) {
            $this->storeChoice($category, $subcategory, $body, $options, $answer, $explanation);
        }

        foreach ((new FiguralGenerator)->generate(30) as [$category, $subcategory, $body, $options, $answer, $explanation, $figure]) {
            $this->storeChoice($category, $subcategory, $body, $options, $answer, $explanation, $figure);
        }
    }

    /**
     * Store a single-correct-answer question (5 points for the key, 0 otherwise).
     *
     * @param  list<string>  $options
     */
    private function storeChoice(string $category, string $subcategory, string $body, array $options, int $answer, string $explanation, ?string $figure = null): void
    {
        $scores = array_fill(0, count($options), 0);
        $scores[$answer] = 5;

        $this->store($category, $subcategory, $body, $options, $scores, $explanation, $figure);
    }

    /**
     * Shuffle options (or sort them when numeric), skip duplicates, and persist the question.
     *
     * @param  list<string>  $options
     * @param  list<int>  $scores
     */
    private function store(string $category, string $subcategory, string $body, array $options, array $scores, string $explanation, ?string $figure = null): void
    {
        $isPictureQuestion = $figure !== null || Question::isPicture($options[0]);
        $key = $isPictureQuestion ? md5($body.$figure.implode('|', $options)) : $body;
        if (isset($this->seenBodies[$key])) {
            return;
        }
        $this->seenBodies[$key] = true;

        $isNumericList = collect($options)->every(fn (string $option): bool => (bool) preg_match('/^(Rp)?[\d.]+( [a-zA-Z²]+)?$/', $option));
        $isLetterList = collect($options)->every(fn (string $option): bool => (bool) preg_match('/^[A-Z]$/', $option));

        if ($isLetterList) {
            $paired = collect($options)->zip($scores)->sortBy(fn ($pair) => $pair[0])->values();
            $options = $paired->map(fn ($pair) => (string) $pair[0])->all();
            $scores = $paired->map(fn ($pair) => (int) $pair[1])->all();
        } elseif ($isNumericList) {
            $paired = collect($options)->zip($scores)->sortBy(fn ($pair) => (int) preg_replace('/\D/', '', $pair[0]))->values();
            $options = $paired->map(fn ($pair) => (string) $pair[0])->all();
            $scores = $paired->map(fn ($pair) => (int) $pair[1])->all();
        } else {
            $order = range(0, count($options) - 1);
            for ($i = count($order) - 1; $i > 0; $i--) {
                $j = mt_rand(0, $i);
                [$order[$i], $order[$j]] = [$order[$j], $order[$i]];
            }
            $options = array_map(fn (int $index): string => $options[$index], $order);
            $scores = array_map(fn (int $index): int => $scores[$index], $order);
        }

        Question::create([
            'category' => $category,
            'subcategory' => $subcategory,
            'body' => $body,
            'figure' => $figure,
            'options' => $options,
            'scores' => $scores,
            'explanation' => $explanation,
        ]);
    }
}
