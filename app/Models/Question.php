<?php

namespace App\Models;

use Database\Factories\QuestionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['category', 'subcategory', 'body', 'figure', 'options', 'scores', 'explanation'])]
class Question extends Model
{
    /** @use HasFactory<QuestionFactory> */
    use HasFactory;

    /**
     * Number of questions, maximum score and passing grade per SKD section.
     *
     * @var array<string, array{label: string, count: int, max: int, passing: int}>
     */
    public const SECTIONS = [
        'twk' => ['label' => 'Tes Wawasan Kebangsaan', 'count' => 30, 'max' => 150, 'passing' => 65],
        'tiu' => ['label' => 'Tes Intelegensia Umum', 'count' => 35, 'max' => 175, 'passing' => 80],
        'tkp' => ['label' => 'Tes Karakteristik Pribadi', 'count' => 45, 'max' => 225, 'passing' => 166],
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'options' => 'array',
            'scores' => 'array',
        ];
    }

    /**
     * Whether an option is a seeder-generated SVG picture rather than plain text.
     */
    public static function isPicture(string $option): bool
    {
        return str_starts_with($option, '<svg');
    }

    /**
     * Score earned for the chosen option index.
     */
    public function scoreFor(?int $optionIndex): int
    {
        return $optionIndex === null ? 0 : (int) ($this->scores[$optionIndex] ?? 0);
    }
}
