<?php

namespace Tests\Feature;

use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(QuestionSeeder::class);
    }

    public function test_solutions_page_lists_questions_with_explanations(): void
    {
        $this->get(route('bank.index'))
            ->assertOk()
            ->assertSee('Lihat Jawaban')
            ->assertSee('Penyelesaian:');
    }

    public function test_solutions_can_be_filtered_by_category_and_keyword(): void
    {
        $this->get(route('bank.index', ['kategori' => 'twk', 'cari' => 'BPUPKI']))
            ->assertOk()
            ->assertSee('BPUPKI')
            ->assertDontSee('>TKP</span>', false);
    }

    public function test_figural_questions_render_svg_figures_and_options(): void
    {
        $this->get(route('bank.index', ['kategori' => 'tiu', 'subtes' => 'Figural']))
            ->assertOk()
            ->assertSee('<svg', false)
            ->assertDontSee('&lt;svg', false);
    }

    public function test_invalid_category_is_rejected(): void
    {
        $this->get(route('bank.index', ['kategori' => 'abc']))->assertSessionHasErrors('kategori');
    }
}
