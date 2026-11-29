@extends('layouts.app')

@section('title', 'Ujian Berlangsung')

@section('header-right')
    <div class="flex items-center gap-4">
        <div class="hidden text-right text-sm sm:block">
            <div class="text-blue-200">Peserta</div>
            <div class="font-semibold">{{ $attempt->participant_name }}</div>
        </div>
        <div class="rounded-lg bg-white/10 px-3 py-1.5 text-center">
            <div class="text-[10px] tracking-wider text-blue-200 uppercase">Sisa Waktu</div>
            <div id="timer" class="font-mono text-xl font-bold tabular-nums">--:--:--</div>
        </div>
    </div>
@endsection

@section('content')
<div id="exam" class="grid gap-6 lg:grid-cols-[1fr_320px]">
    <section class="rounded-xl bg-white shadow-sm">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-5 py-3">
            <div class="font-semibold">Soal No. <span id="q-number">1</span></div>
            <span id="q-category" class="rounded-full bg-blue-100 px-3 py-0.5 text-xs font-semibold text-blue-900"></span>
        </div>

        <div class="px-5 py-5">
            <p id="q-body" class="text-lg leading-relaxed whitespace-pre-line"></p>
            <div id="q-figure" class="mt-4 hidden"></div>
            <div id="q-options" class="mt-5 space-y-2"></div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-5 py-4">
            <button id="btn-prev" class="rounded-lg border border-slate-300 px-4 py-2 font-medium hover:bg-slate-50 disabled:opacity-40">‹ Sebelumnya</button>
            <label class="flex cursor-pointer items-center gap-2 rounded-lg bg-amber-100 px-4 py-2 font-medium text-amber-900">
                <input id="btn-flag" type="checkbox" class="size-4"> Ragu-ragu
            </label>
            <button id="btn-next" class="rounded-lg bg-blue-800 px-4 py-2 font-medium text-white hover:bg-blue-900 disabled:opacity-40">Selanjutnya ›</button>
        </div>
        <p id="save-status" class="px-5 pb-3 text-right text-xs text-slate-400"></p>
    </section>

    <aside class="space-y-4">
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <div class="mb-3 flex items-center justify-between text-sm">
                <span class="font-semibold">Nomor Soal</span>
                <span class="text-slate-500"><span id="answered-count">0</span>/{{ $questions->count() }} dijawab</span>
            </div>
            <div id="nav-grid" class="space-y-3"></div>
            <div class="mt-4 flex flex-wrap gap-3 text-xs text-slate-500">
                <span class="flex items-center gap-1"><span class="size-3 rounded bg-emerald-500"></span>Dijawab</span>
                <span class="flex items-center gap-1"><span class="size-3 rounded bg-amber-400"></span>Ragu-ragu</span>
                <span class="flex items-center gap-1"><span class="size-3 rounded border border-slate-300"></span>Belum</span>
                <span class="flex items-center gap-1"><span class="size-3 rounded ring-2 ring-blue-700"></span>Aktif</span>
            </div>
        </div>
        <button id="btn-finish" class="w-full rounded-lg bg-red-600 px-4 py-3 font-semibold text-white hover:bg-red-700">Selesai Ujian</button>
    </aside>
</div>

<div id="finish-modal" class="fixed inset-0 z-50 hidden place-items-center bg-black/50 p-4">
    <div class="w-full max-w-md rounded-xl bg-white p-6 shadow-xl">
        <h2 class="text-lg font-bold">Akhiri ujian sekarang?</h2>
        <p id="finish-summary" class="mt-2 text-slate-600"></p>
        <p class="mt-2 text-sm text-slate-500">Setelah diakhiri, jawaban tidak dapat diubah lagi.</p>
        <div class="mt-5 flex justify-end gap-2">
            <button id="btn-cancel" class="rounded-lg border border-slate-300 px-4 py-2">Kembali</button>
            <form id="finish-form" method="POST" action="{{ route('exam.finish', $attempt) }}">
                @csrf
                <button class="rounded-lg bg-red-600 px-4 py-2 font-semibold text-white">Ya, Selesai</button>
            </form>
        </div>
    </div>
</div>

<script>
    window.examData = {
        questions: @json($questions),
        answers: @json((object) ($attempt->answers ?? [])),
        flags: @json($attempt->flags ?? []),
        remainingSeconds: {{ $remainingSeconds }},
        saveUrl: @json(route('exam.answer', $attempt)),
    };
</script>
@endsection
