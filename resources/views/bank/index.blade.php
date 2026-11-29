@extends('layouts.app')

@section('title', 'Pembahasan Soal')

@section('content')
@php $labels = ['A', 'B', 'C', 'D', 'E']; @endphp

<div class="rounded-xl bg-white p-6 shadow-sm">
    <h1 class="text-2xl font-bold text-blue-950">Penyelesaian Masalah &amp; Pembahasan Soal</h1>
    <p class="mt-1 text-slate-600">
        Pelajari seluruh bank soal beserta kunci jawaban dan cara penyelesaiannya. Coba jawab dulu sendiri, lalu tekan
        <strong>Lihat Jawaban &amp; Pembahasan</strong> untuk mencocokkan.
    </p>

    <div class="mt-5 flex flex-wrap gap-2">
        <a href="{{ route('bank.index', array_filter(['cari' => $search])) }}"
           class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $category === null ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">Semua</a>
        @foreach ($sections as $key => $section)
            <a href="{{ route('bank.index', array_filter(['kategori' => $key, 'cari' => $search])) }}"
               class="rounded-full px-4 py-1.5 text-sm font-semibold {{ $category === $key ? 'bg-blue-800 text-white' : 'bg-slate-100 text-slate-700 hover:bg-slate-200' }}">
                {{ strtoupper($key) }} <span class="font-normal opacity-75">· {{ $section['label'] }}</span>
            </a>
        @endforeach
    </div>

    <form method="GET" action="{{ route('bank.index') }}" class="mt-4 grid gap-3 sm:grid-cols-[1fr_220px_auto]">
        @if ($category) <input type="hidden" name="kategori" value="{{ $category }}"> @endif
        <input name="cari" value="{{ $search }}" placeholder="Cari kata kunci, mis. Pancasila, diskon, gratifikasi…"
               class="rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-600 focus:ring-2 focus:ring-blue-200 focus:outline-none">
        <select name="subtes" class="rounded-lg border border-slate-300 px-3 py-2">
            <option value="">Semua materi</option>
            @foreach ($subcategories as $name => $total)
                <option value="{{ $name }}" @selected($subcategory === $name)>{{ $name }} ({{ $total }})</option>
            @endforeach
        </select>
        <button class="rounded-lg bg-blue-800 px-5 py-2 font-semibold text-white hover:bg-blue-900">Tampilkan</button>
    </form>
</div>

<div class="mt-6 rounded-xl border border-blue-100 bg-blue-50 p-5 text-sm text-blue-950">
    <h2 class="font-bold">Strategi menyelesaikan soal</h2>
    <div class="mt-2 grid gap-4 sm:grid-cols-3">
        <div><strong>TWK:</strong> kenali kata kunci (tanggal, pasal, tokoh). Hafalkan pasal-pasal pokok UUD dan urutan peristiwa sejarah. Coret opsi yang jelas tidak relevan.</div>
        <div><strong>TIU:</strong> cari pola dulu (selisih, rasio, bergantian). Untuk silogisme, ubah ke bentuk p → q. Untuk soal cerita, tulis yang diketahui lalu susun persamaan.</div>
        <div><strong>TKP:</strong> pilih sikap yang paling proaktif, solutif, sesuai aturan, dan mengutamakan kepentingan publik. Hindari opsi menolak, menghindar, atau melanggar aturan.</div>
    </div>
</div>

<p class="mt-6 mb-3 text-sm text-slate-500">
    Menampilkan {{ $questions->firstItem() ?? 0 }}–{{ $questions->lastItem() ?? 0 }} dari {{ $questions->total() }} soal
</p>

<div class="space-y-4">
    @forelse ($questions as $question)
        @php
            $isTkp = $question->category === 'tkp';
            $best = array_search(max($question->scores), $question->scores, true);
        @endphp
        <article class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="rounded-full bg-blue-100 px-2.5 py-0.5 font-semibold text-blue-900">{{ strtoupper($question->category) }}</span>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-600">{{ $question->subcategory }}</span>
                <span class="text-slate-400">#{{ $questions->firstItem() + $loop->index }}</span>
            </div>
            <p class="mt-3 whitespace-pre-line">{{ $question->body }}</p>
            @if ($question->figure)
                <div class="mt-3">{!! $question->figure !!}</div>
            @endif
            <ol class="mt-3 space-y-1 text-sm">
                @foreach ($question->options as $index => $option)
                    <li class="flex items-center gap-2 px-3 py-1"><span class="font-bold">{{ $labels[$index] }}.</span> @if (\App\Models\Question::isPicture($option)){!! $option !!}@else{{ $option }}@endif</li>
                @endforeach
            </ol>

            <details class="group mt-3">
                <summary class="inline-flex cursor-pointer list-none items-center gap-1 rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">
                    <span class="group-open:hidden">Lihat Jawaban &amp; Pembahasan</span>
                    <span class="hidden group-open:inline">Sembunyikan</span>
                </summary>
                <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 p-4 text-sm">
                    @if ($isTkp)
                        <p class="font-semibold text-emerald-900">Jawaban terbaik: {{ $labels[$best] }} (skor 5)</p>
                        <table class="mt-2 text-sm">
                            @foreach ($question->options as $index => $option)
                                <tr>
                                    <td class="pr-3 font-bold">{{ $labels[$index] }}</td>
                                    <td class="pr-3">{{ $question->scores[$index] }} poin</td>
                                    <td class="text-slate-600">{{ $option }}</td>
                                </tr>
                            @endforeach
                        </table>
                    @else
                        <p class="font-semibold text-emerald-900">Jawaban: {{ $labels[$best] }}@unless (\App\Models\Question::isPicture($question->options[$best])). {{ $question->options[$best] }}@endunless</p>
                    @endif
                    @if ($question->explanation)
                        <p class="mt-2 text-slate-700"><strong>Penyelesaian:</strong> {{ $question->explanation }}</p>
                    @endif
                </div>
            </details>
        </article>
    @empty
        <div class="rounded-xl bg-white p-8 text-center text-slate-500 shadow-sm">Tidak ada soal yang cocok dengan pencarian.</div>
    @endforelse
</div>

<div class="mt-6">
    {{ $questions->links() }}
</div>
@endsection
