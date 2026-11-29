@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
<div class="grid gap-6 lg:grid-cols-3">
    <section class="space-y-6 lg:col-span-2">
        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h1 class="text-2xl font-bold text-blue-950">Tryout Seleksi Kompetensi Dasar (SKD)</h1>
            <p class="mt-2 text-slate-600">
                Simulasi ini meniru format CAT BKN: <strong>110 soal</strong> dalam <strong>{{ $duration }} menit</strong>.
                Soal diambil acak dari bank soal setiap kali ujian dimulai, sehingga setiap percobaan berbeda.
            </p>

            <div class="mt-5 overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-slate-50 text-slate-500">
                        <tr>
                            <th class="px-3 py-2">Subtes</th>
                            <th class="px-3 py-2 text-center">Jumlah Soal</th>
                            <th class="px-3 py-2 text-center">Nilai Maks.</th>
                            <th class="px-3 py-2 text-center">Ambang Batas</th>
                            <th class="px-3 py-2 text-center">Bank Soal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($sections as $key => $section)
                            <tr>
                                <td class="px-3 py-2"><span class="font-semibold">{{ strtoupper($key) }}</span> · {{ $section['label'] }}</td>
                                <td class="px-3 py-2 text-center">{{ $section['count'] }}</td>
                                <td class="px-3 py-2 text-center">{{ $section['max'] }}</td>
                                <td class="px-3 py-2 text-center font-semibold text-blue-900">{{ $section['passing'] }}</td>
                                <td class="px-3 py-2 text-center text-slate-500">{{ $bankCounts[$key] ?? 0 }} soal</td>
                            </tr>
                        @endforeach
                        <tr class="bg-slate-50 font-semibold">
                            <td class="px-3 py-2">Total</td>
                            <td class="px-3 py-2 text-center">110</td>
                            <td class="px-3 py-2 text-center">550</td>
                            <td class="px-3 py-2 text-center">311</td>
                            <td class="px-3 py-2 text-center text-slate-500">{{ $bankCounts->sum() }} soal</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-blue-950">Cara Pengerjaan</h2>
            <ol class="mt-3 list-decimal space-y-2 pl-5 text-slate-700">
                <li>Isi nama peserta, centang persetujuan tata tertib, lalu tekan <strong>Mulai Ujian</strong>. Waktu {{ $duration }} menit langsung berjalan.</li>
                <li>Soal disajikan berurutan: TWK (no. 1–30), TIU (no. 31–65), lalu TKP (no. 66–110). Anda bebas berpindah soal.</li>
                <li>Klik salah satu pilihan A–E untuk menjawab. Jawaban tersimpan otomatis dan dapat diubah selama waktu masih ada.</li>
                <li>Gunakan tombol <strong>Ragu-ragu</strong> untuk menandai soal yang ingin ditinjau kembali.</li>
                <li>Panel nomor soal menunjukkan status: <span class="rounded bg-emerald-500 px-1.5 text-white">hijau</span> sudah dijawab, <span class="rounded bg-amber-400 px-1.5">kuning</span> ragu-ragu, <span class="rounded border border-slate-300 bg-white px-1.5">putih</span> belum dijawab.</li>
                <li>Tekan <strong>Selesai Ujian</strong> bila sudah yakin. Jika waktu habis, jawaban otomatis dikumpulkan.</li>
                <li>Skor dan pembahasan lengkap tampil setelah ujian selesai.</li>
            </ol>
        </div>

        <div class="rounded-xl bg-white p-6 shadow-sm">
            <h2 class="text-lg font-bold text-blue-950">Sistem Penilaian</h2>
            <ul class="mt-3 list-disc space-y-2 pl-5 text-slate-700">
                <li><strong>TWK &amp; TIU:</strong> jawaban benar bernilai 5, jawaban salah atau kosong bernilai 0.</li>
                <li><strong>TKP:</strong> tidak ada jawaban salah. Setiap pilihan bernilai 1 sampai 5 sesuai kualitas sikapnya; soal kosong bernilai 0.</li>
                <li>Peserta dinyatakan <strong>memenuhi nilai ambang batas</strong> bila skor TWK ≥ 65, TIU ≥ 80, <em>dan</em> TKP ≥ 166 sekaligus. Total skor tinggi tidak menolong jika salah satu subtes di bawah ambang batas.</li>
                <li>Tidak ada pengurangan nilai, jadi usahakan semua soal terjawab.</li>
            </ul>
        </div>
    </section>

    <aside class="space-y-6">
        <form method="POST" action="{{ route('exam.start') }}" class="rounded-xl bg-white p-6 shadow-sm">
            @csrf
            <h2 class="text-lg font-bold text-blue-950">Mulai Ujian</h2>

            <label for="participant_name" class="mt-4 block text-sm font-medium">Nama Peserta</label>
            <input id="participant_name" name="participant_name" value="{{ old('participant_name') }}" required maxlength="100"
                   class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 focus:border-blue-600 focus:ring-2 focus:ring-blue-200 focus:outline-none"
                   placeholder="Nama lengkap">
            @error('participant_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

            <div class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">
                <p class="font-semibold">Tata tertib</p>
                <ul class="mt-1 list-disc space-y-1 pl-4">
                    <li>Kerjakan secara mandiri tanpa membuka sumber lain.</li>
                    <li>Siapkan kertas buram untuk menghitung.</li>
                    <li>Jangan menutup halaman — waktu tetap berjalan meski halaman ditutup.</li>
                </ul>
            </div>

            <label class="mt-4 flex items-start gap-2 text-sm">
                <input type="checkbox" name="agree" value="1" class="mt-0.5 size-4" @checked(old('agree'))>
                <span>Saya telah membaca cara pengerjaan dan menyetujui tata tertib ujian.</span>
            </label>
            @error('agree') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

            <button class="mt-5 w-full rounded-lg bg-blue-800 px-4 py-3 font-semibold text-white hover:bg-blue-900">
                Mulai Ujian ({{ $duration }} menit)
            </button>
        </form>

        <div class="rounded-xl bg-white p-6 text-sm text-slate-600 shadow-sm">
            <h2 class="font-bold text-blue-950">Tips</h2>
            <ul class="mt-2 list-disc space-y-1 pl-4">
                <li>Rata-rata waktu ±55 detik per soal.</li>
                <li>Kerjakan TKP dengan jujur memilih sikap paling ideal sebagai ASN.</li>
                <li>Lewati soal hitungan yang lama, tandai ragu-ragu, kembali di akhir.</li>
            </ul>
            <a href="{{ route('bank.index') }}" class="mt-4 block rounded-lg border border-blue-800 px-4 py-2 text-center font-semibold text-blue-800 hover:bg-blue-50">
                Belajar dari Pembahasan Soal →
            </a>
        </div>
    </aside>
</div>
@endsection
