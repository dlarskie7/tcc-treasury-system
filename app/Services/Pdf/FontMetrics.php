<?php
declare(strict_types=1);

namespace App\Services\Pdf;

/**
 * Character widths (1/1000 em) of the standard Helvetica fonts for the printable ASCII range,
 * so text can be measured for alignment and wrapping. Other characters use 556 (an average width).
 */
final class FontMetrics
{
    private const REGULAR = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, // 32-47
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, // 48-63
        1015, 667, 667, 722, 722, 667, 611, 778, 722, 278, 500, 667, 556, 833, 722, 778, // 64-79
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 278, 278, 278, 469, 556, // 80-95
        333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500, 222, 833, 556, 556, // 96-111
        556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584,      // 112-126
    ];

    private const BOLD = [
        278, 333, 474, 556, 556, 889, 722, 238, 333, 333, 389, 584, 278, 333, 278, 278,
        556, 556, 556, 556, 556, 556, 556, 556, 556, 556, 333, 333, 584, 584, 584, 611,
        975, 722, 722, 722, 722, 667, 611, 778, 722, 278, 556, 722, 611, 833, 722, 778,
        667, 778, 722, 667, 611, 722, 667, 944, 667, 667, 611, 333, 278, 333, 584, 556,
        333, 556, 611, 556, 611, 556, 333, 611, 611, 278, 278, 556, 278, 889, 611, 611,
        611, 611, 389, 556, 333, 611, 556, 778, 556, 556, 500, 389, 280, 389, 584,
    ];

    private static array $cache = [];

    /** @return array<int,int> byte value => width */
    public static function widths(string $style): array
    {
        $bold = str_contains($style, 'B');
        $key = $bold ? 'B' : 'R';
        if (!isset(self::$cache[$key])) {
            $table = array_fill(0, 256, 556);
            foreach ($bold ? self::BOLD : self::REGULAR as $i => $w) {
                $table[32 + $i] = $w;
            }
            // a few common Windows-1252 characters
            $table[0x85] = 1000; // …
            $table[0x91] = $table[0x92] = $bold ? 278 : 222; // ‘ ’
            $table[0x93] = $table[0x94] = $bold ? 500 : 333; // “ ”
            $table[0x96] = 556;  // –
            $table[0x97] = 1000; // —
            $table[0xB7] = 278;  // ·
            $table[0xA0] = 278;
            self::$cache[$key] = $table;
        }
        return self::$cache[$key];
    }
}
