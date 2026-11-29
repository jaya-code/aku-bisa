<?php

namespace Database\Seeders;

/**
 * Builds large numbers of CPNS-style questions from fact tables and numeric patterns.
 *
 * Every generator returns items shaped as
 * [category, subcategory, body, options (5), index of correct option, explanation].
 * Randomness relies on mt_rand so the seeder can make the output reproducible with mt_srand.
 */
class QuestionGenerator
{
    private const NAMES = ['Andi', 'Budi', 'Citra', 'Dewi', 'Eko', 'Fajar', 'Gita', 'Hana', 'Indra', 'Joko', 'Kiki', 'Lina', 'Rudi', 'Sari', 'Tono', 'Wati'];

    private const LETTERS = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ';

    /**
     * @param  array{pasal: array<string, string>, peristiwa: array<string, string>, tokoh: array<string, string>, sinonim: array<string, string>, antonim: array<string, string>}  $facts
     * @return list<array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string}>
     */
    public function fromFacts(array $facts): array
    {
        $items = [];

        foreach ($facts['pasal'] as $article => $content) {
            $items[] = $this->choice('twk', 'Pilar Negara', "Pasal {$article} UUD NRI 1945 mengatur bahwa ...", $content, $facts['pasal'], "Pasal {$article} UUD NRI 1945: {$content}.");
            $items[] = $this->choice('twk', 'Pilar Negara', "Ketentuan \"{$content}\" terdapat dalam UUD NRI 1945 Pasal ...", $article, array_keys($facts['pasal']), "Ketentuan tersebut merupakan bunyi Pasal {$article} UUD NRI 1945.");
        }

        foreach ($facts['peristiwa'] as $event => $date) {
            $items[] = $this->choice('twk', 'Nasionalisme', "{$event} terjadi pada tanggal ...", $date, $facts['peristiwa'], "{$event}: {$date}.");
            $items[] = $this->choice('twk', 'Nasionalisme', "Peristiwa yang terjadi pada tanggal {$date} adalah ...", $event, array_keys($facts['peristiwa']), "Pada {$date} terjadi: {$event}.");
        }

        foreach ($facts['tokoh'] as $role => $name) {
            $items[] = $this->choice('twk', 'Nasionalisme', "Tokoh yang dikenal sebagai {$role} adalah ...", $name, $facts['tokoh'], "{$name} dikenal sebagai {$role}.");
            $items[] = $this->choice('twk', 'Nasionalisme', "{$name} dikenal sebagai ...", ucfirst($role), array_map('ucfirst', array_keys($facts['tokoh'])), "{$name} adalah {$role}.");
        }

        foreach ($facts['sinonim'] as $word => $synonym) {
            $items[] = $this->choice('tiu', 'Sinonim', "{$word} = ...", $synonym, $facts['sinonim'], "{$word} bersinonim (bermakna sama) dengan \"".strtolower($synonym).'".');
        }

        foreach ($facts['antonim'] as $word => $antonym) {
            $items[] = $this->choice('tiu', 'Antonim', "{$word} >< ...", $antonym, $facts['antonim'], "Lawan kata {$word} adalah \"".strtolower($antonym).'".');
        }

        return $items;
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string}>
     */
    public function numberSeries(int $count): array
    {
        $items = [];

        for ($n = 0; $n < $count; $n++) {
            [$terms, $rule] = match ($n % 10) {
                0 => $this->arithmeticSeries(),
                1 => $this->geometricSeries(),
                2 => $this->growingDifferenceSeries(),
                3 => $this->alternatingOperationSeries(),
                4 => $this->powerSeries(2),
                5 => $this->decreasingSeries(),
                6 => $this->interleavedSeries(),
                7 => $this->fibonacciSeries(),
                8 => $this->doubleMinusSeries(),
                default => $this->powerSeries(3),
            };

            $answer = array_pop($terms);
            [$options, $correct] = $this->numericOptions($answer);
            $items[] = ['tiu', 'Deret Angka', 'Lanjutkan deret berikut: '.implode(', ', $terms).', ...', $options, $correct, "{$rule} Jawaban: {$answer}."];
        }

        return $items;
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string}>
     */
    public function letterSeries(int $count): array
    {
        $items = [];

        for ($n = 0; $n < $count; $n++) {
            if ($n % 2 === 0) {
                $step = mt_rand(1, 4);
                $start = mt_rand(0, 25 - 5 * $step);
                $positions = array_map(fn (int $i): int => $start + $i * $step, range(0, 5));
                $rule = "Pola: setiap huruf maju {$step} langkah dalam urutan abjad.";
            } else {
                $a = mt_rand(1, 3);
                $b = mt_rand(1, 3);
                $start = mt_rand(0, 25 - 3 * ($a + $b));
                $positions = [$start];
                for ($i = 1; $i < 7; $i++) {
                    $positions[] = $positions[$i - 1] + ($i % 2 === 1 ? $a : $b);
                }
                $rule = "Pola: lompatan huruf bergantian +{$a}, +{$b}, +{$a}, +{$b}, ...";
            }

            $answer = array_pop($positions);
            $values = [$answer];
            while (count($values) < 5) {
                $candidate = $answer + mt_rand(-5, 5);
                if ($candidate >= 0 && $candidate <= 25 && ! in_array($candidate, $values, true)) {
                    $values[] = $candidate;
                }
            }
            sort($values);

            $letter = fn (int $position): string => self::LETTERS[$position];
            $items[] = [
                'tiu', 'Deret Huruf',
                'Lanjutkan deret huruf berikut: '.implode(', ', array_map($letter, $positions)).', ...',
                array_map($letter, $values),
                array_search($answer, $values, true),
                "{$rule} Jawaban: {$letter($answer)}.",
            ];
        }

        return $items;
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string}>
     */
    public function arithmetic(int $count): array
    {
        $items = [];

        for ($n = 0; $n < $count; $n++) {
            [$body, $answer, $explanation] = match ($n % 10) {
                0 => $this->percentOf(),
                1 => $this->multiplySubtract(),
                2 => $this->divideAdd(),
                3 => $this->linearEquation(),
                4 => $this->square(),
                5 => $this->greatestCommonDivisor(),
                6 => $this->leastCommonMultiple(),
                7 => $this->decimalProduct(),
                8 => $this->averageOfFive(),
                default => $this->percentChange(),
            };

            [$options, $correct] = $this->numericOptions($answer);
            $items[] = ['tiu', 'Aritmetika', $body, $options, $correct, $explanation];
        }

        return $items;
    }

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string}>
     */
    public function wordProblems(int $count): array
    {
        $items = [];

        for ($n = 0; $n < $count; $n++) {
            [$body, $answer, $explanation, $unit] = match ($n % 10) {
                0 => $this->discountProblem(),
                1 => $this->distanceProblem(),
                2 => $this->teamworkProblem(),
                3 => $this->ratioProblem(),
                4 => $this->ageProblem(),
                5 => $this->profitProblem(),
                6 => $this->combinedAverageProblem(),
                7 => $this->mapScaleProblem(),
                8 => $this->simpleInterestProblem(),
                default => $this->circleAreaProblem(),
            };

            $step = $unit === 'rupiah' ? max(1000, (int) (10 ** floor(log10(max(1, $answer))) / 2)) : null;
            [$options, $correct] = $this->numericOptions($answer, $step);
            $options = array_map(fn (string $value): string => $this->formatUnit((int) $value, $unit), $options);
            $items[] = ['tiu', 'Soal Cerita', $body, $options, $correct, $explanation];
        }

        return $items;
    }

    /**
     * Build a single-answer item whose distractors come from the other values of the same table.
     *
     * @param  array<array-key, string>  $pool
     * @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string}
     */
    private function choice(string $category, string $subcategory, string $body, string $correct, array $pool, string $explanation): array
    {
        $candidates = array_values(array_unique(array_filter(array_values($pool), fn (string $value): bool => $value !== $correct)));
        $distractors = [];

        while (count($distractors) < 4) {
            $pick = $candidates[mt_rand(0, count($candidates) - 1)];
            if (! in_array($pick, $distractors, true)) {
                $distractors[] = $pick;
            }
        }

        return [$category, $subcategory, $body, [$correct, ...$distractors], 0, $explanation];
    }

    /**
     * Five unique positive numbers around the answer, sorted ascending.
     *
     * @return array{0: list<string>, 1: int}
     */
    private function numericOptions(int $answer, ?int $step = null): array
    {
        $spread = $step ?? max(2, (int) round(abs($answer) * 0.08));
        $jitter = $step === null ? 1 : 0;
        $values = [$answer];

        while (count($values) < 5) {
            $candidate = $answer + mt_rand(-4, 4) * $spread + mt_rand(-$jitter, $jitter);
            if ($candidate > 0 && ! in_array($candidate, $values, true)) {
                $values[] = $candidate;
            }
        }

        sort($values);

        return [array_map('strval', $values), array_search($answer, $values, true)];
    }

    private function formatUnit(int $value, string $unit): string
    {
        return match ($unit) {
            'rupiah' => 'Rp'.number_format($value, 0, ',', '.'),
            '' => (string) $value,
            default => "{$value} {$unit}",
        };
    }

    private function name(): string
    {
        return self::NAMES[mt_rand(0, count(self::NAMES) - 1)];
    }

    /** @return array{0: list<int>, 1: string} */
    private function arithmeticSeries(): array
    {
        $start = mt_rand(2, 30);
        $step = mt_rand(3, 13);

        return [array_map(fn (int $i): int => $start + $i * $step, range(0, 6)), "Pola: setiap suku ditambah {$step}."];
    }

    /** @return array{0: list<int>, 1: string} */
    private function geometricSeries(): array
    {
        $ratio = mt_rand(2, 3);
        $base = mt_rand(1, 5);

        return [array_map(fn (int $i): int => $base * $ratio ** $i, range(0, 5)), "Pola: setiap suku dikali {$ratio}."];
    }

    /** @return array{0: list<int>, 1: string} */
    private function growingDifferenceSeries(): array
    {
        $terms = [mt_rand(1, 20)];
        $diff = mt_rand(1, 5);
        $grow = mt_rand(1, 3);
        for ($i = 1; $i < 7; $i++) {
            $terms[] = $terms[$i - 1] + $diff + ($i - 1) * $grow;
        }

        return [$terms, "Pola: selisih antarsuku {$diff}, ".($diff + $grow).', '.($diff + 2 * $grow).", ... (selisihnya bertambah {$grow})."];
    }

    /** @return array{0: list<int>, 1: string} */
    private function alternatingOperationSeries(): array
    {
        $a = mt_rand(1, 6);
        $b = mt_rand(2, 3);
        $terms = [mt_rand(1, 9)];
        for ($i = 1; $i < 6; $i++) {
            $terms[] = $i % 2 === 1 ? $terms[$i - 1] + $a : $terms[$i - 1] * $b;
        }

        return [$terms, "Pola bergantian: +{$a}, ×{$b}, +{$a}, ×{$b}, ..."];
    }

    /** @return array{0: list<int>, 1: string} */
    private function powerSeries(int $power): array
    {
        $offset = mt_rand(1, $power === 2 ? 12 : 4);
        $name = $power === 2 ? 'kuadrat' : 'kubik';

        return [array_map(fn (int $i): int => ($offset + $i) ** $power, range(0, 5)), "Pola: bilangan {$name} berurutan mulai {$offset}^{$power}."];
    }

    /** @return array{0: list<int>, 1: string} */
    private function decreasingSeries(): array
    {
        $step = mt_rand(3, 12);
        $start = mt_rand(80, 150);

        return [array_map(fn (int $i): int => $start - $i * $step, range(0, 6)), "Pola: setiap suku dikurangi {$step}."];
    }

    /** @return array{0: list<int>, 1: string} */
    private function interleavedSeries(): array
    {
        $first = mt_rand(1, 20);
        $second = mt_rand(30, 60);
        $a = mt_rand(2, 6);
        $b = mt_rand(2, 6);
        $terms = [];
        for ($i = 0; $i < 8; $i++) {
            $terms[] = $i % 2 === 0 ? $first + intdiv($i, 2) * $a : $second - intdiv($i, 2) * $b;
        }

        return [$terms, "Ada dua deret yang berselang-seling: suku ganjil ({$first}, ".($first + $a).", ...) bertambah {$a}, suku genap ({$second}, ".($second - $b).", ...) berkurang {$b}."];
    }

    /** @return array{0: list<int>, 1: string} */
    private function fibonacciSeries(): array
    {
        $terms = [mt_rand(1, 6), mt_rand(2, 9)];
        for ($i = 2; $i < 7; $i++) {
            $terms[] = $terms[$i - 1] + $terms[$i - 2];
        }

        return [$terms, 'Pola: setiap suku adalah jumlah dua suku sebelumnya.'];
    }

    /** @return array{0: list<int>, 1: string} */
    private function doubleMinusSeries(): array
    {
        $minus = mt_rand(1, 4);
        $terms = [mt_rand($minus + 2, $minus + 8)];
        for ($i = 1; $i < 6; $i++) {
            $terms[] = $terms[$i - 1] * 2 - $minus;
        }

        return [$terms, "Pola: setiap suku dikali 2 lalu dikurangi {$minus}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function percentOf(): array
    {
        $percent = [5, 10, 12, 15, 20, 25, 30, 35, 40, 45, 60, 75][mt_rand(0, 11)];
        $value = mt_rand(4, 60) * 20;
        $answer = intdiv($percent * $value, 100);

        return ["Berapakah {$percent}% dari {$value}?", $answer, "{$percent}/100 × {$value} = {$answer}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function multiplySubtract(): array
    {
        $a = mt_rand(12, 79);
        $b = mt_rand(11, 39);
        $c = mt_rand(10, 199);
        $answer = $a * $b - $c;

        return ["Hasil dari {$a} × {$b} − {$c} adalah ...", $answer, "{$a} × {$b} = ".($a * $b).", dikurangi {$c} = {$answer}. Kerjakan perkalian lebih dulu."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function divideAdd(): array
    {
        $divisor = mt_rand(3, 15);
        $quotient = mt_rand(12, 80);
        $add = mt_rand(10, 120);
        $dividend = $divisor * $quotient;
        $answer = $quotient + $add;

        return ["Hasil dari {$dividend} : {$divisor} + {$add} adalah ...", $answer, "{$dividend} : {$divisor} = {$quotient}, ditambah {$add} = {$answer}. Pembagian dikerjakan sebelum penjumlahan."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function linearEquation(): array
    {
        $x = mt_rand(2, 25);
        $a = mt_rand(2, 12);
        $b = mt_rand(1, 60);
        $result = $a * $x + $b;

        return ["Jika {$a}x + {$b} = {$result}, maka nilai x adalah ...", $x, "{$a}x = {$result} − {$b} = ".($result - $b).', sehingga x = '.($result - $b)." : {$a} = {$x}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function square(): array
    {
        $base = mt_rand(11, 35);
        $answer = $base ** 2;

        return ["Nilai dari {$base}² adalah ...", $answer, "{$base} × {$base} = {$answer}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function greatestCommonDivisor(): array
    {
        $gcd = mt_rand(2, 15);
        $pairs = [[2, 3], [3, 4], [2, 5], [3, 5], [4, 5], [5, 6], [3, 7], [4, 7], [5, 7], [5, 8], [7, 9]];
        [$m, $k] = $pairs[mt_rand(0, count($pairs) - 1)];
        $a = $gcd * $m;
        $b = $gcd * $k;

        return ["FPB (faktor persekutuan terbesar) dari {$a} dan {$b} adalah ...", $gcd, "{$a} = {$gcd} × {$m} dan {$b} = {$gcd} × {$k}; {$m} dan {$k} tidak memiliki faktor sekutu, jadi FPB = {$gcd}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function leastCommonMultiple(): array
    {
        $gcd = mt_rand(2, 6);
        $pairs = [[2, 3], [3, 4], [2, 5], [3, 5], [4, 5], [5, 6], [3, 7], [4, 7]];
        [$m, $k] = $pairs[mt_rand(0, count($pairs) - 1)];
        $a = $gcd * $m;
        $b = $gcd * $k;
        $lcm = $gcd * $m * $k;

        return ["KPK (kelipatan persekutuan terkecil) dari {$a} dan {$b} adalah ...", $lcm, "KPK = {$a} × {$b} : FPB = ".($a * $b)." : {$gcd} = {$lcm}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function decimalProduct(): array
    {
        $factors = [['0,25', 4], ['0,5', 2], ['0,2', 5], ['0,125', 8], ['1,5', 2], ['2,5', 2], ['0,75', 4]];
        [$label, $divisor] = $factors[mt_rand(0, count($factors) - 1)];
        $value = mt_rand(5, 60) * $divisor;
        $numeric = (float) str_replace(',', '.', $label);
        $answer = (int) round($numeric * $value);

        return ["Hasil dari {$label} × {$value} adalah ...", $answer, "{$label} × {$value} = {$answer}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function averageOfFive(): array
    {
        $mean = mt_rand(50, 90);
        $values = [];
        for ($i = 0; $i < 4; $i++) {
            $values[] = $mean + mt_rand(-12, 12);
        }
        $values[] = $mean * 5 - array_sum($values);
        shuffle($values);

        return ['Rata-rata dari '.implode(', ', $values).' adalah ...', $mean, 'Jumlah = '.array_sum($values).", dibagi 5 = {$mean}."];
    }

    /** @return array{0: string, 1: int, 2: string} */
    private function percentChange(): array
    {
        $before = mt_rand(2, 40) * 100;
        $percent = [10, 20, 25, 30, 40, 50][mt_rand(0, 5)];
        $after = $before + intdiv($before * $percent, 100);

        return ["Sebuah nilai naik dari {$before} menjadi {$after}. Persentase kenaikannya adalah ... %", $percent, 'Kenaikan = '.($after - $before)."; ({$after} − {$before}) : {$before} × 100% = {$percent}%."];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function discountProblem(): array
    {
        $price = mt_rand(5, 60) * 10000;
        $discount = [10, 15, 20, 25, 30, 40, 50][mt_rand(0, 6)];
        $answer = $price - intdiv($price * $discount, 100);
        $name = $this->name();

        return [
            "{$name} membeli tas seharga Rp".number_format($price, 0, ',', '.')." dengan diskon {$discount}%. Uang yang harus dibayar {$name} adalah ...",
            $answer,
            'Diskon = '.$discount.'% × '.number_format($price, 0, ',', '.').' = '.number_format($price - $answer, 0, ',', '.').'; yang dibayar = '.number_format($answer, 0, ',', '.').'.',
            'rupiah',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function distanceProblem(): array
    {
        $speed = [40, 45, 50, 60, 64, 72, 80, 90][mt_rand(0, 7)];
        $hours = [2, 3, 4, 5][mt_rand(0, 3)];
        do {
            $minutes = [0, 15, 30, 45][mt_rand(0, 3)];
        } while (($speed * $minutes) % 60 !== 0);
        $distance = intdiv($speed * ($hours * 60 + $minutes), 60);
        $name = $this->name();
        $duration = $minutes ? "{$hours} jam {$minutes} menit" : "{$hours} jam";
        $decimalHours = str_replace('.', ',', (string) ($hours + $minutes / 60));

        return [
            "{$name} mengendarai mobil dengan kecepatan rata-rata {$speed} km/jam selama {$duration}. Jarak yang ditempuh adalah ...",
            $distance,
            "Jarak = kecepatan × waktu = {$speed} × {$decimalHours} jam = {$distance} km.",
            'km',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function teamworkProblem(): array
    {
        $pairs = [[6, 12, 4], [10, 15, 6], [12, 24, 8], [20, 30, 12], [6, 3, 2], [4, 12, 3], [15, 10, 6], [18, 9, 6], [20, 5, 4], [30, 6, 5], [24, 8, 6], [12, 6, 4], [36, 18, 12], [40, 10, 8]];
        [$a, $b, $together] = $pairs[mt_rand(0, count($pairs) - 1)];
        $first = $this->name();
        do {
            $second = $this->name();
        } while ($second === $first);

        return [
            "{$first} dapat menyelesaikan suatu pekerjaan dalam {$a} hari, sedangkan {$second} dalam {$b} hari. Jika bekerja bersama, pekerjaan selesai dalam ...",
            $together,
            "1/{$a} + 1/{$b} = 1/{$together}, sehingga waktu bersama = {$together} hari.",
            'hari',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function ratioProblem(): array
    {
        $p = mt_rand(1, 5);
        do {
            $q = mt_rand(2, 7);
        } while ($q === $p);
        $unit = mt_rand(2, 30) * 5000;
        $total = ($p + $q) * $unit;
        $first = $this->name();
        do {
            $second = $this->name();
        } while ($second === $first);

        return [
            'Uang sebesar Rp'.number_format($total, 0, ',', '.')." dibagikan kepada {$first} dan {$second} dengan perbandingan {$p} : {$q}. Bagian {$first} adalah ...",
            $p * $unit,
            "Bagian {$first} = {$p}/".($p + $q).' × '.number_format($total, 0, ',', '.').' = '.number_format($p * $unit, 0, ',', '.').'.',
            'rupiah',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function ageProblem(): array
    {
        $older = mt_rand(25, 60);
        $younger = mt_rand(5, $older - 5);
        $sum = $older + $younger;
        $difference = $older - $younger;

        return [
            "Jumlah umur ayah dan anak adalah {$sum} tahun, sedangkan selisih umur keduanya {$difference} tahun. Umur ayah adalah ...",
            $older,
            "Umur ayah = (jumlah + selisih) : 2 = ({$sum} + {$difference}) : 2 = {$older} tahun.",
            'tahun',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function profitProblem(): array
    {
        $cost = mt_rand(4, 50) * 10000;
        $percent = [10, 15, 20, 25, 30, 40, 50][mt_rand(0, 6)];
        $answer = $cost + intdiv($cost * $percent, 100);

        return [
            'Seorang pedagang membeli barang seharga Rp'.number_format($cost, 0, ',', '.')." dan ingin untung {$percent}%. Harga jual barang tersebut adalah ...",
            $answer,
            'Untung = '.$percent.'% × '.number_format($cost, 0, ',', '.').' = '.number_format($answer - $cost, 0, ',', '.').'; harga jual = '.number_format($answer, 0, ',', '.').'.',
            'rupiah',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function combinedAverageProblem(): array
    {
        do {
            $n1 = mt_rand(10, 30);
            $n2 = mt_rand(10, 30);
            $a1 = mt_rand(60, 90);
            $a2 = mt_rand(60, 90);
            $total = $n1 * $a1 + $n2 * $a2;
        } while ($a1 === $a2 || $total % ($n1 + $n2) !== 0);
        $answer = intdiv($total, $n1 + $n2);

        return [
            "Kelas A berisi {$n1} siswa dengan rata-rata nilai {$a1}, dan kelas B berisi {$n2} siswa dengan rata-rata {$a2}. Rata-rata nilai gabungan kedua kelas adalah ...",
            $answer,
            "({$n1} × {$a1} + {$n2} × {$a2}) : ".($n1 + $n2)." = {$total} : ".($n1 + $n2)." = {$answer}.",
            '',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function mapScaleProblem(): array
    {
        $scale = [100000, 200000, 250000, 400000, 500000, 1000000][mt_rand(0, 5)];
        $mapDistance = mt_rand(2, 20);
        $answer = intdiv($scale * $mapDistance, 100000);

        return [
            'Sebuah peta berskala 1 : '.number_format($scale, 0, ',', '.').". Jarak dua kota pada peta {$mapDistance} cm. Jarak sebenarnya adalah ...",
            $answer,
            "{$mapDistance} × ".number_format($scale, 0, ',', '.').' = '.number_format($scale * $mapDistance, 0, ',', '.')." cm = {$answer} km.",
            'km',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function simpleInterestProblem(): array
    {
        $principal = mt_rand(1, 20) * 1200000;
        $rate = [6, 8, 9, 10, 12, 15][mt_rand(0, 5)];
        $months = [3, 4, 6, 8, 9, 12][mt_rand(0, 5)];
        $answer = intdiv($principal * $rate * $months, 1200);

        return [
            'Modal sebesar Rp'.number_format($principal, 0, ',', '.')." ditabung dengan bunga tunggal {$rate}% per tahun. Besar bunga setelah {$months} bulan adalah ...",
            $answer,
            'Bunga = '.number_format($principal, 0, ',', '.')." × {$rate}% × {$months}/12 = ".number_format($answer, 0, ',', '.').'.',
            'rupiah',
        ];
    }

    /** @return array{0: string, 1: int, 2: string, 3: string} */
    private function circleAreaProblem(): array
    {
        $radius = 7 * mt_rand(1, 6);
        $answer = intdiv(22 * $radius * $radius, 7);

        return [
            "Luas lingkaran dengan jari-jari {$radius} cm adalah ... (π = 22/7)",
            $answer,
            "Luas = π × r² = 22/7 × {$radius} × {$radius} = {$answer} cm².",
            'cm²',
        ];
    }
}
