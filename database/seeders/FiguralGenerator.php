<?php

namespace Database\Seeders;

/**
 * Generates figural (picture pattern) TIU questions as inline SVG.
 *
 * Question types follow the common CPNS figural grid: serial (rotation, shading, clock hands,
 * shape cycle, element count, movement), 3×3 matrix, analogy, odd-one-out and mirror image.
 * Pictures are composed at random for every question so no two questions share the same figure.
 *
 * Each item is [category, subcategory, body, options (SVG strings), correct index, explanation, figure HTML|null].
 */
class FiguralGenerator
{
    /** Base shapes: number of polygon sides, 0 = circle, -4 = diamond. */
    private const SHAPES = [0, 3, 4, 5, 6, -4];

    private const SHAPE_NAMES = [0 => 'lingkaran', 3 => 'segitiga', 4 => 'persegi', 5 => 'segilima', 6 => 'segienam', -4 => 'belah ketupat'];

    private const FILLS = ['none', 'solid', 'hatch'];

    private const FILL_NAMES = ['none' => 'putih (kosong)', 'solid' => 'hitam (penuh)', 'hatch' => 'arsir garis'];

    private const MARKERS = ['dot', 'square', 'triangle', 'bar'];

    /** Letters without any rotational or mirror symmetry. */
    private const LETTERS = ['F', 'G', 'J', 'L', 'P', 'R'];

    /** Clockwise positions around a square frame. */
    private const POSITIONS = [[-16, -16], [0, -16], [16, -16], [16, 0], [16, 16], [0, 16], [-16, 16], [-16, 0]];

    private const SERIAL_BODY = 'Perhatikan deret gambar berikut. Gambar manakah yang tepat untuk menggantikan tanda tanya?';

    /**
     * @return list<array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string|null}>
     */
    public function generate(int $perType): array
    {
        $items = [];

        for ($i = 0; $i < $perType; $i++) {
            $items[] = $this->rotationSeries();
            $items[] = $this->shadingSeries();
            $items[] = $this->clockSeries();
            $items[] = $this->shapeCycleSeries();
            $items[] = $this->countSeries();
            $items[] = $this->movementSeries();
            $items[] = $this->matrix();
            $items[] = $this->analogy();
            $items[] = $this->oddMirror();
            $items[] = $this->oddCount();
            $items[] = $this->mirrorImage();
        }

        return $items;
    }

    // ---------------------------------------------------------------- question types

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function rotationSeries(): array
    {
        $glyph = $this->randomGlyph();
        $step = [45, 90, 135, -45, -90][mt_rand(0, 4)];
        $start = 45 * mt_rand(0, 7);
        $frames = array_map(fn (int $i): string => $this->glyphSvg($glyph, $start + $i * $step), range(0, 3));
        $answer = [$this->normalize($start + 4 * $step), false];

        $states = $this->uniqueStates([$answer, [$answer[0], true]], fn (): array => [45 * mt_rand(0, 7), mt_rand(0, 3) === 0]);
        $direction = $step > 0 ? 'searah jarum jam' : 'berlawanan arah jarum jam';

        return $this->item(
            self::SERIAL_BODY,
            array_map(fn (array $s): string => $this->glyphSvg($glyph, $s[0], $s[1]), $states),
            'Setiap langkah gambar diputar '.abs($step)."° {$direction}. Putar gambar keempat dengan cara yang sama. Hati-hati dengan pilihan yang dicerminkan: bentuknya mirip, tetapi tidak dapat diperoleh dengan memutar.",
            $this->row([...$frames, $this->questionMark()]),
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function shadingSeries(): array
    {
        $sectors = [4, 6, 8][mt_rand(0, 2)];
        $outline = [0, 4][mt_rand(0, 1)];
        $firstStep = mt_rand(1, 2);
        $secondStep = $sectors > 4 ? mt_rand(1, 2) : 0;
        $a = mt_rand(0, $sectors - 1);
        $b = ($a + intdiv($sectors, 2)) % $sectors;
        $state = fn (int $i): array => [($a + $i * $firstStep) % $sectors, (($b - $i * $secondStep) % $sectors + $sectors) % $sectors];

        $draw = fn (array $s): string => $this->sectorSvg($sectors, $s, $outline);
        $frames = array_map(fn (int $i): string => $draw($state($i)), range(0, 3));
        $states = $this->uniqueStates([$state(4)], fn (): array => [mt_rand(0, $sectors - 1), mt_rand(0, $sectors - 1)]);

        $rule = $secondStep === 0
            ? "Bagian berarsir pertama bergeser {$firstStep} bagian searah jarum jam, sedangkan bagian berarsir kedua tetap di tempatnya."
            : "Bagian berarsir pertama bergeser {$firstStep} bagian searah jarum jam, sedangkan bagian berarsir kedua bergeser {$secondStep} bagian berlawanan arah jarum jam.";

        return $this->item(
            self::SERIAL_BODY,
            array_map($draw, $states),
            "Bangun dibagi menjadi {$sectors} bagian. {$rule}",
            $this->row([...$frames, $this->questionMark()]),
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function clockSeries(): array
    {
        $hourStep = [30, 45, 60, 90][mt_rand(0, 3)];
        $minuteStep = [90, 180, -90, -45, 135][mt_rand(0, 4)];
        $hourStart = 30 * mt_rand(0, 11);
        $minuteStart = 45 * mt_rand(0, 7);
        $state = fn (int $i): array => [$this->normalize($hourStart + $i * $hourStep), $this->normalize($minuteStart + $i * $minuteStep)];

        $frames = array_map(fn (int $i): string => $this->clockSvg(...$state($i)), range(0, 3));
        $answer = $state(4);
        $states = $this->uniqueStates([$answer, [$answer[1], $answer[0]]], fn (): array => [30 * mt_rand(0, 11), 45 * mt_rand(0, 7)]);

        $minuteDirection = $minuteStep > 0 ? 'searah' : 'berlawanan arah';

        return $this->item(
            self::SERIAL_BODY,
            array_map(fn (array $s): string => $this->clockSvg(...$s), $states),
            "Jarum pendek berputar {$hourStep}° searah jarum jam setiap langkah, sedangkan jarum panjang berputar ".abs($minuteStep)."° {$minuteDirection} jarum jam. Jangan tertukar antara jarum panjang dan jarum pendek.",
            $this->row([...$frames, $this->questionMark()]),
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function shapeCycleSeries(): array
    {
        $shapes = $this->pick(self::SHAPES, 3);
        $fills = $this->pick(self::FILLS, 2);
        $state = fn (int $i): array => [$shapes[$i % 3], $fills[$i % 2]];

        $draw = fn (array $s): string => $this->frame($this->shapeMarkup($s[0], 19, $s[1]));
        $frames = array_map(fn (int $i): string => $draw($state($i)), range(0, 4));
        $states = $this->uniqueStates([$state(5)], fn (): array => [$shapes[mt_rand(0, 2)], self::FILLS[mt_rand(0, 2)]]);

        $names = implode(' → ', array_map(fn (int $shape): string => self::SHAPE_NAMES[$shape], $shapes));

        return $this->item(
            self::SERIAL_BODY,
            array_map($draw, $states),
            "Bentuk berulang setiap 3 langkah ({$names}), sedangkan warna berselang-seling ".self::FILL_NAMES[$fills[0]].' dan '.self::FILL_NAMES[$fills[1]].'. Gambar ke-6 adalah '.self::SHAPE_NAMES[$shapes[2]].' berwarna '.self::FILL_NAMES[$fills[1]].'.',
            $this->row([...$frames, $this->questionMark()]),
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function countSeries(): array
    {
        $shape = self::SHAPES[mt_rand(0, count(self::SHAPES) - 1)];
        $step = [1, 2, -1, -2][mt_rand(0, 3)];
        $start = $step > 0 ? mt_rand(1, 9 - 4 * $step) : mt_rand(1 - 4 * $step, 9);
        $counts = array_map(fn (int $i): int => $start + $i * $step, range(0, 3));
        $answer = $start + 4 * $step;

        $draw = fn (int $dots): string => $this->frame($this->shapeMarkup($shape, 21, 'none').$this->dotsMarkup(max(0, $dots), 8));
        $values = $this->uniqueStates([$answer], fn (): int => mt_rand(0, 9));

        return $this->item(
            self::SERIAL_BODY,
            array_map($draw, $values),
            'Jumlah titik di dalam bangun '.($step > 0 ? 'bertambah ' : 'berkurang ').abs($step).' setiap langkah: '.implode(', ', $counts).", sehingga gambar berikutnya berisi {$answer} titik.",
            $this->row([...array_map($draw, $counts), $this->questionMark()]),
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function movementSeries(): array
    {
        $dotStep = mt_rand(1, 3);
        $squareStep = mt_rand(1, 2);
        $dotStart = mt_rand(0, 7);
        $squareStart = mt_rand(0, 7);
        $state = fn (int $i): array => [($dotStart + $i * $dotStep) % 8, (($squareStart - $i * $squareStep) % 8 + 8) % 8];

        $frames = array_map(fn (int $i): string => $this->positionSvg(...$state($i)), range(0, 3));
        $states = $this->uniqueStates([$state(4)], fn (): array => [mt_rand(0, 7), mt_rand(0, 7)]);

        return $this->item(
            'Perhatikan perpindahan bulatan hitam dan kotak kecil pada deret berikut. Gambar manakah yang tepat untuk menggantikan tanda tanya?',
            array_map(fn (array $s): string => $this->positionSvg(...$s), $states),
            "Bulatan hitam bergerak {$dotStep} langkah searah jarum jam, sedangkan kotak kecil bergerak {$squareStep} langkah berlawanan arah jarum jam di sepanjang tepi bingkai (8 titik: sudut dan tengah sisi).",
            $this->row([...$frames, $this->questionMark()]),
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function matrix(): array
    {
        $shapes = $this->pick(self::SHAPES, 3);
        $fills = $this->pick(self::FILLS, 3);
        $cell = fn (int $row, int $column): array => [$shapes[($row + $column) % 3], $fills[$column]];
        $draw = fn (array $s): string => $this->frame($this->shapeMarkup($s[0], 19, $s[1]));

        $cells = [];
        for ($row = 0; $row < 3; $row++) {
            for ($column = 0; $column < 3; $column++) {
                $cells[] = $row === 2 && $column === 2 ? $this->questionMark() : $draw($cell($row, $column));
            }
        }

        $answer = $cell(2, 2);
        $states = $this->uniqueStates([$answer], fn (): array => [$shapes[mt_rand(0, 2)], $fills[mt_rand(0, 2)]]);

        return $this->item(
            'Perhatikan susunan gambar 3 × 3 berikut. Gambar manakah yang tepat untuk mengisi kotak bertanda tanya?',
            array_map($draw, $states),
            'Setiap baris dan setiap kolom memuat ketiga bentuk tepat satu kali, dan warna ditentukan oleh kolom ('.implode(', ', array_map(fn (string $fill): string => self::FILL_NAMES[$fill], $fills)).'). Kotak kosong ada di kolom ketiga, sehingga jawabannya '.self::SHAPE_NAMES[$answer[0]].' berwarna '.self::FILL_NAMES[$answer[1]].'.',
            '<div class="grid w-max grid-cols-3 gap-1">'.implode('', $cells).'</div>',
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function analogy(): array
    {
        $transforms = [
            'diputar 90° searah jarum jam' => fn (array $s): array => [$this->normalize($s[0] + 90), $s[1], $s[2]],
            'diputar 180°' => fn (array $s): array => [$this->normalize($s[0] + 180), $s[1], $s[2]],
            'diputar 90° berlawanan arah jarum jam' => fn (array $s): array => [$this->normalize($s[0] - 90), $s[1], $s[2]],
            'dicerminkan kiri-kanan' => fn (array $s): array => [$this->normalize(-$s[0]), ! $s[1], $s[2]],
            'dibalik warnanya (putih menjadi hitam)' => fn (array $s): array => [$s[0], $s[1], $s[2] === 'solid' ? 'none' : 'solid'],
            'diputar 90° searah jarum jam lalu dibalik warnanya' => fn (array $s): array => [$this->normalize($s[0] + 90), $s[1], $s[2] === 'solid' ? 'none' : 'solid'],
        ];
        $names = array_keys($transforms);
        $name = $names[mt_rand(0, count($names) - 1)];
        $transform = $transforms[$name];

        $first = $this->randomGlyph(allowLetters: false);
        $second = $this->randomGlyph(allowLetters: false);
        $first['fill'] = 'none';
        $second['fill'] = 'none';

        $a = [45 * mt_rand(0, 7), false, 'none'];
        $c = [90 * mt_rand(0, 3), false, 'none'];
        $states = [$transform($c), $c];
        foreach ($transforms as $other) {
            $states[] = $other($c);
        }
        $states = $this->uniqueStates(array_values(array_unique($states, SORT_REGULAR)), fn (): array => [45 * mt_rand(0, 7), (bool) mt_rand(0, 1), self::FILLS[mt_rand(0, 1)]]);

        $draw = fn (array $glyph, array $s): string => $this->glyphSvg([...$glyph, 'fill' => $s[2]], $s[0], $s[1]);
        $separator = fn (string $symbol): string => '<span class="text-xl font-bold">'.$symbol.'</span>';

        return $this->item(
            'Gambar pertama berhubungan dengan gambar kedua. Dengan hubungan yang sama, gambar manakah yang tepat menggantikan tanda tanya?',
            array_map(fn (array $s): string => $draw($second, $s), array_slice($states, 0, 5)),
            "Gambar kedua adalah gambar pertama yang {$name}. Lakukan perubahan yang sama pada gambar ketiga.",
            $this->row([
                $draw($first, $a), $separator(':'), $draw($first, $transform($a)),
                $separator('='), $draw($second, $c), $separator(':'), $this->questionMark(),
            ]),
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: null} */
    private function oddMirror(): array
    {
        $glyph = $this->randomGlyph();
        $angles = $this->uniqueStates([], fn (): int => 45 * mt_rand(0, 7));

        $options = [$this->glyphSvg($glyph, $angles[0], true)];
        foreach (array_slice($angles, 1) as $angle) {
            $options[] = $this->glyphSvg($glyph, $angle);
        }

        return $this->item(
            'Empat gambar berikut merupakan satu gambar yang sama dalam posisi diputar. Manakah gambar yang berbeda (tidak dapat diperoleh hanya dengan memutar)?',
            $options,
            'Gambar jawaban adalah hasil pencerminan. Bandingkan letak unsur-unsur kecil terhadap satu sama lain: pada empat gambar lainnya urutannya sama searah jarum jam, sedangkan pada gambar jawaban urutannya terbalik.',
            null,
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: null} */
    private function oddCount(): array
    {
        $sides = [3, 4, 5, 6];
        shuffle($sides);
        $oddSides = $sides[0];
        $oddDots = $oddSides + ([-1, 1][mt_rand(0, 1)]);
        $fill = ['none', 'hatch'][mt_rand(0, 1)];

        $draw = fn (int $polygonSides, int $dots): string => $this->frame($this->shapeMarkup($polygonSides, 22, $fill).$this->dotsMarkup($dots, 7));
        $options = [$draw($oddSides, $oddDots)];
        foreach (array_slice($sides, 1) as $polygonSides) {
            $options[] = $draw($polygonSides, $polygonSides);
        }
        $options[] = $draw(-4, 4);

        return $this->item(
            'Manakah gambar yang tidak sesuai dengan pola gambar lainnya?',
            $options,
            "Pada gambar lain, jumlah titik di dalam bangun sama dengan jumlah sisi bangunnya. Gambar jawaban berupa bangun bersisi {$oddSides} tetapi berisi {$oddDots} titik.",
            null,
        );
    }

    /** @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string} */
    private function mirrorImage(): array
    {
        $glyph = $this->randomGlyph();
        $angle = 45 * mt_rand(0, 7);
        $states = $this->uniqueStates([
            [$this->normalize(-$angle), true],
            [$angle, false],
            [$this->normalize(180 - $angle), true],
            [$this->normalize($angle + 180), false],
        ], fn (): array => [45 * mt_rand(0, 7), (bool) mt_rand(0, 1)]);

        $mirror = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 16 60" width="16" height="64" stroke="currentColor"><path d="M8 2 L8 58" stroke-width="3" stroke-dasharray="4 3"/></svg>';

        return $this->item(
            'Sebuah cermin diletakkan tegak di sebelah kanan gambar berikut. Manakah bayangan gambar tersebut di dalam cermin?',
            array_map(fn (array $s): string => $this->glyphSvg($glyph, $s[0], $s[1]), $states),
            'Cermin tegak membalik gambar kiri-kanan, sedangkan atas-bawah tetap. Bagian yang semula di kanan berpindah ke kiri. Pilihan yang dibalik atas-bawah atau hanya diputar bukan bayangan cermin.',
            $this->row([$this->glyphSvg($glyph, $angle), $mirror]),
        );
    }

    // ---------------------------------------------------------------- helpers

    /**
     * @param  list<string>  $options  first option is the correct one
     * @return array{0: string, 1: string, 2: string, 3: list<string>, 4: int, 5: string, 6: string|null}
     */
    private function item(string $body, array $options, string $explanation, ?string $figure): array
    {
        return ['tiu', 'Figural', $body, $options, 0, $explanation, $figure];
    }

    /**
     * Fill up to five distinct states, starting with the given ones (the first is the answer).
     *
     * @template T
     *
     * @param  list<T>  $states
     * @param  callable(): T  $random
     * @return list<T>
     */
    private function uniqueStates(array $states, callable $random): array
    {
        $states = array_slice($states, 0, 5);
        while (count($states) < 5) {
            $candidate = $random();
            if (! in_array($candidate, $states, true)) {
                $states[] = $candidate;
            }
        }

        return $states;
    }

    /**
     * @template T
     *
     * @param  list<T>  $values
     * @return list<T>
     */
    private function pick(array $values, int $count): array
    {
        $copy = $values;
        for ($i = count($copy) - 1; $i > 0; $i--) {
            $j = mt_rand(0, $i);
            [$copy[$i], $copy[$j]] = [$copy[$j], $copy[$i]];
        }

        return array_slice($copy, 0, $count);
    }

    private function normalize(int $angle): int
    {
        return (($angle % 360) + 360) % 360;
    }

    /**
     * A random chiral glyph: either a letter, or a base shape carrying two different markers whose
     * angular gap is not 0° or 180°, which guarantees that no rotation equals its mirror image.
     *
     * @return array{type: string, letter?: string, shape?: int, fill: string, markers?: list<array{0: string, 1: int}>}
     */
    private function randomGlyph(bool $allowLetters = true): array
    {
        if ($allowLetters && mt_rand(1, 4) === 1) {
            return ['type' => 'letter', 'letter' => self::LETTERS[mt_rand(0, count(self::LETTERS) - 1)], 'fill' => 'none'];
        }

        [$firstMarker, $secondMarker] = $this->pick(self::MARKERS, 2);
        $firstAngle = 45 * mt_rand(0, 7);
        $gap = [90, 135, -90, -135][mt_rand(0, 3)];

        return [
            'type' => 'composed',
            'shape' => self::SHAPES[mt_rand(0, count(self::SHAPES) - 1)],
            'fill' => ['none', 'none', 'hatch'][mt_rand(0, 2)],
            'markers' => [[$firstMarker, $firstAngle], [$secondMarker, $firstAngle + $gap]],
        ];
    }

    /**
     * @param  array{type: string, letter?: string, shape?: int, fill: string, markers?: list<array{0: string, 1: int}>}  $glyph
     */
    private function glyphSvg(array $glyph, int $angle, bool $mirrored = false): string
    {
        if ($glyph['type'] === 'letter') {
            $content = '<text x="0" y="12" text-anchor="middle" font-size="36" font-weight="700" font-family="Arial, Helvetica, sans-serif" fill="currentColor" stroke="none">'.$glyph['letter'].'</text>';
        } else {
            $markerColor = $glyph['fill'] === 'solid' ? '#fff' : 'currentColor';
            $content = $this->shapeMarkup($glyph['shape'], 21, $glyph['fill']);
            $markerRadius = match ($glyph['shape']) {
                3 => 7.5,
                -4 => 9.5,
                5 => 11,
                default => 12,
            };
            foreach ($glyph['markers'] as [$type, $markerAngle]) {
                $content .= $this->markerMarkup($type, $markerAngle, $markerColor, $markerRadius);
            }
        }

        $scale = $mirrored ? ' scale(-1 1)' : '';

        return $this->frame('<g transform="rotate('.$this->normalize($angle).')'.$scale.'">'.$content.'</g>');
    }

    private function shapeMarkup(int $shape, float $radius, string $fill): string
    {
        $fillAttribute = match ($fill) {
            'solid' => ' fill="currentColor"',
            'hatch' => ' fill="url(#hatch)"',
            default => '',
        };

        if ($shape === 0) {
            return '<circle r="'.($radius - 2).'"'.$fillAttribute.'/>';
        }

        $sides = abs($shape);
        $offset = $shape === -4 ? 0 : ($sides === 4 ? M_PI / 4 : 0);
        $points = [];
        for ($i = 0; $i < $sides; $i++) {
            $theta = -M_PI / 2 + $offset + 2 * M_PI * $i / $sides;
            $points[] = round($radius * cos($theta), 1).','.round($radius * sin($theta), 1);
        }

        return '<polygon points="'.implode(' ', $points).'"'.$fillAttribute.'/>';
    }

    private function markerMarkup(string $type, int $angle, string $color, float $radius): string
    {
        $theta = deg2rad($angle - 90);
        $x = round($radius * cos($theta), 1);
        $y = round($radius * sin($theta), 1);

        return match ($type) {
            'dot' => '<circle cx="'.$x.'" cy="'.$y.'" r="4.5" fill="'.$color.'" stroke="none"/>',
            'square' => '<rect x="'.($x - 4).'" y="'.($y - 4).'" width="8" height="8" fill="'.$color.'" stroke="none" transform="rotate('.$angle.' '.$x.' '.$y.')"/>',
            'triangle' => '<polygon points="0,-6 5.5,4 -5.5,4" fill="'.$color.'" stroke="none" transform="translate('.$x.' '.$y.') rotate('.$angle.')"/>',
            default => '<path d="M0 0 L'.round(($radius + 5) * cos($theta), 1).' '.round(($radius + 5) * sin($theta), 1).'" stroke="'.$color.'" stroke-width="3"/>',
        };
    }

    private function dotsMarkup(int $count, float $spacing): string
    {
        $dots = '';
        $rows = (int) ceil($count / 3);
        for ($i = 0; $i < $count; $i++) {
            $row = intdiv($i, 3);
            $inRow = min(3, $count - $row * 3);
            $x = (($i % 3) - ($inRow - 1) / 2) * $spacing;
            $y = ($row - ($rows - 1) / 2) * $spacing;
            $dots .= '<circle cx="'.$x.'" cy="'.$y.'" r="2.8" fill="currentColor" stroke="none"/>';
        }

        return $dots;
    }

    /**
     * @param  array{0: int, 1: int}  $shaded
     */
    private function sectorSvg(int $sectors, array $shaded, int $outline): string
    {
        $isCircle = $outline === 0;
        $radius = $isCircle ? 20 : 29;
        $point = fn (float $degrees): string => round($radius * cos(deg2rad($degrees)), 2).' '.round($radius * sin(deg2rad($degrees)), 2);

        $inner = '';
        foreach (array_unique($shaded) as $index) {
            $start = -90 + $index * 360 / $sectors;
            $end = -90 + ($index + 1) * 360 / $sectors;
            $inner .= '<path d="M0 0 L'.$point($start).' A'.$radius.' '.$radius.' 0 0 1 '.$point($end).' Z" fill="currentColor" stroke="none"/>';
        }
        for ($i = 0; $i < $sectors; $i++) {
            $inner .= '<path d="M0 0 L'.$point(-90 + $i * 360 / $sectors).'" stroke-width="1.5"/>';
        }

        if ($isCircle) {
            return $this->frame($inner.'<circle r="20"/>');
        }

        return $this->frame('<clipPath id="square-clip"><rect x="-19" y="-19" width="38" height="38"/></clipPath>'
            .'<g clip-path="url(#square-clip)">'.$inner.'</g><rect x="-19" y="-19" width="38" height="38"/>');
    }

    private function clockSvg(int $hourAngle, int $minuteAngle): string
    {
        $hand = function (int $angle, float $length, float $width): string {
            $theta = deg2rad($angle - 90);

            return '<path d="M0 0 L'.round($length * cos($theta), 1).' '.round($length * sin($theta), 1).'" stroke-width="'.$width.'"/>';
        };

        $ticks = '';
        foreach ([0, 90, 180, 270] as $tick) {
            $theta = deg2rad($tick - 90);
            $ticks .= '<path d="M'.round(16 * cos($theta), 1).' '.round(16 * sin($theta), 1).' L'.round(20 * cos($theta), 1).' '.round(20 * sin($theta), 1).'" stroke-width="1.5"/>';
        }

        return $this->frame('<circle r="21"/>'.$ticks.$hand($minuteAngle, 16, 2).$hand($hourAngle, 10, 3.5).'<circle r="2" fill="currentColor"/>');
    }

    private function positionSvg(int $dotPosition, int $squarePosition): string
    {
        [$dx, $dy] = self::POSITIONS[$dotPosition];
        [$sx, $sy] = self::POSITIONS[$squarePosition];

        return $this->frame(
            '<rect x="-16" y="-16" width="32" height="32" stroke-width="1" stroke-dasharray="2 3"/>'
            .'<rect x="'.($sx - 5).'" y="'.($sy - 5).'" width="10" height="10" stroke-width="2"/>'
            .'<circle cx="'.$dx.'" cy="'.$dy.'" r="4.5" fill="currentColor" stroke="none"/>'
        );
    }

    private function frame(string $content): string
    {
        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="-30 -30 60 60" width="64" height="64" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">'
            .'<defs><pattern id="hatch" width="4" height="4" patternUnits="userSpaceOnUse" patternTransform="rotate(45)"><path d="M0 0 L0 4" stroke="currentColor" stroke-width="1.4"/></pattern></defs>'
            .'<rect x="-28" y="-28" width="56" height="56" rx="6" stroke-width="1" opacity="0.35"/>'
            .$content.'</svg>';
    }

    private function questionMark(): string
    {
        return $this->frame('<text x="0" y="9" text-anchor="middle" font-size="26" font-weight="700" fill="currentColor" stroke="none">?</text>');
    }

    /**
     * @param  list<string>  $parts
     */
    private function row(array $parts): string
    {
        return '<div class="flex flex-wrap items-center gap-2">'.implode('', $parts).'</div>';
    }
}
