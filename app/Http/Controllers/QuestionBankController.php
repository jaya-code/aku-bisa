<?php

namespace App\Http\Controllers;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuestionBankController extends Controller
{
    /**
     * Browse the question bank with answer keys and explanations.
     */
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'kategori' => ['nullable', 'in:twk,tiu,tkp'],
            'subtes' => ['nullable', 'string', 'max:100'],
            'cari' => ['nullable', 'string', 'max:100'],
        ]);

        $category = $validated['kategori'] ?? null;
        $subcategory = $validated['subtes'] ?? null;
        $search = $validated['cari'] ?? null;

        $questions = Question::query()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->when($subcategory, fn ($query) => $query->where('subcategory', $subcategory))
            ->when($search, fn ($query) => $query->where(fn ($inner) => $inner
                ->where('body', 'like', "%{$search}%")
                ->orWhere('explanation', 'like', "%{$search}%")))
            ->orderBy('category')
            ->orderBy('subcategory')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        $subcategories = Question::query()
            ->when($category, fn ($query) => $query->where('category', $category))
            ->selectRaw('subcategory, count(*) as total')
            ->groupBy('subcategory')
            ->orderBy('subcategory')
            ->pluck('total', 'subcategory');

        return view('bank.index', [
            'questions' => $questions,
            'subcategories' => $subcategories,
            'sections' => Question::SECTIONS,
            'category' => $category,
            'subcategory' => $subcategory,
            'search' => $search,
        ]);
    }
}
