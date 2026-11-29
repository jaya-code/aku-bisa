@extends('layouts.app')

@section('title', 'Hasil Ujian')

@section('content')
@php
    $labels = ['A', 'B', 'C', 'D', 'E'];
    $scores = ['twk' => $attempt->twk_score, 'tiu' => $attempt->tiu_score, 'tkp' => $attempt->tkp_score];
    $answeredCount = count($answers);
    $duration = $attempt->started_at->diff($attempt->finished_at);
@endphp

<div class="rounded-xl bg-white p-6 shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-sm text-slate-500">Hasil Simulasi SKD</p>
            <h1 class="text-2xl font-bold text-blue-950">{{ $attempt->participant_name }}</h1>
            <p class="mt-1 text-sm text-slate-500">
                {{ $attempt->started_at->translatedFormat('d M Y, H:i') }} · durasi {{ $duration->format('%h jam %i menit %s detik') }} · {{ $answeredCount }}/110 soal dijawab
            </p>
        </div>
        <div class="text-right">
            <div class="text-sm text-slate-500">Total Skor</div>
            <div class="text-4xl font-bold text-blue-900">{{ $attempt->totalScore() }}<span class="text-lg text-slate-400">/550</span></div>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach ($sections as $key => $section)
            @php $passed = $scores[$key] >= $section['passing']; @endphp
            <div class="rounded-lg border p-4 {{ $passed ? 'border-emerald-200 bg-emerald-50' : 'border-red-200 bg-red-50' }}">
                <div class="flex items-center justify-between">
                    <span class="font-semibold">{{ strtoupper($key) }}</span>
                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $passed ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white' }}">{{ $passed ? 'Lulus' : 'Belum' }}</span>
                </div>
                <div class="mt-2 text-3xl font-bold">{{ $scores[$key] }}<span class="text-base text-slate-400">/{{ $section['max'] }}</span></div>
                <div class="mt-2 h-2 rounded-full bg-white">
                    <div class="h-2 rounded-full {{ $passed ? 'bg-emerald-500' : 'bg-red-500' }}" style="width: {{ min(100, round($scores[$key] / $section['max'] * 100)) }}%"></div>
                </div>
                <div class="mt-1 text-xs text-slate-500">Ambang batas {{ $section['passing'] }}</div>
            </div>
        @endforeach
    </div>

    <div class="mt-6 rounded-lg p-4 text-center font-semibold {{ $attempt->hasPassed() ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white' }}">
        {{ $attempt->hasPassed() ? 'SELAMAT! Anda MEMENUHI nilai ambang batas SKD.' : 'Anda BELUM memenuhi nilai ambang batas SKD. Terus berlatih!' }}
    </div>

    <div class="mt-4 flex flex-wrap justify-center gap-3">
        <a href="{{ route('home') }}" class="rounded-lg bg-blue-800 px-5 py-2.5 font-semibold text-white hover:bg-blue-900">Coba Lagi dengan Soal Baru</a>
        <a href="#pembahasan" class="rounded-lg border border-slate-300 px-5 py-2.5 font-semibold hover:bg-slate-50">Lihat Pembahasan</a>
    </div>
</div>

<h2 id="pembahasan" class="mt-8 mb-3 text-xl font-bold text-blue-950">Pembahasan</h2>
<div class="space-y-4">
    @foreach ($questions as $index => $question)
        @php
            $chosen = array_key_exists($question->id, $answers) ? (int) $answers[$question->id] : null;
            $earned = $question->scoreFor($chosen);
            $isTkp = $question->category === 'tkp';
            $best = array_search(max($question->scores), $question->scores, true);
        @endphp
        <article class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-2 text-sm">
                <span class="font-semibold">No. {{ $index + 1 }} · {{ strtoupper($question->category) }} · <span class="font-normal text-slate-500">{{ $question->subcategory }}</span></span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold
                    {{ $chosen === null ? 'bg-slate-200 text-slate-600' : ($earned === 5 ? 'bg-emerald-100 text-emerald-800' : ($isTkp ? 'bg-amber-100 text-amber-800' : 'bg-red-100 text-red-800')) }}">
                    {{ $chosen === null ? 'Tidak dijawab' : ($isTkp ? "Skor {$earned}" : ($earned === 5 ? 'Benar +5' : 'Salah +0')) }}
                </span>
            </div>
            <p class="mt-3 whitespace-pre-line">{{ $question->body }}</p>
            @if ($question->figure)
                <div class="mt-3">{!! $question->figure !!}</div>
            @endif
            <ul class="mt-3 space-y-1.5 text-sm">
                @foreach ($question->options as $optionIndex => $option)
                    <li class="flex gap-2 rounded-md px-3 py-1.5
                        {{ $optionIndex === $best ? 'bg-emerald-50 font-medium text-emerald-900' : '' }}
                        {{ $optionIndex === $chosen && $optionIndex !== $best ? 'bg-red-50 text-red-900' : '' }}">
                        <span class="font-bold">{{ $labels[$optionIndex] }}.</span>
                        <span class="flex-1">@if (\App\Models\Question::isPicture($option)){!! $option !!}@else{{ $option }}@endif</span>
                        @if ($isTkp) <span class="text-xs text-slate-500">({{ $question->scores[$optionIndex] }})</span> @endif
                        @if ($optionIndex === $chosen) <span class="text-xs">← jawaban Anda</span> @endif
                    </li>
                @endforeach
            </ul>
            @if ($question->explanation)
                <p class="mt-3 rounded-md bg-blue-50 px-3 py-2 text-sm text-blue-950"><strong>Pembahasan:</strong> {{ $question->explanation }}</p>
            @endif
        </article>
    @endforeach
</div>
@endsection
