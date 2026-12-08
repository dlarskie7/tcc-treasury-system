<?php
declare(strict_types=1);

namespace App\Services;

/** Amounts in words for Official Receipts: 1,250.50 → "One Thousand Two Hundred Fifty Pesos and 50/100 Only". */
final class NumberWords
{
    private const ONES = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
    private const TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];
    private const SCALES = ['', 'Thousand', 'Million', 'Billion'];

    public static function peso(float $amount): string
    {
        $amount = round(abs($amount), 2);
        $whole = (int) floor($amount);
        $cents = (int) round(($amount - $whole) * 100);
        $words = $whole === 0 ? 'Zero' : self::words($whole);
        return $words . ' Peso' . ($whole === 1 ? '' : 's') . ($cents > 0 ? sprintf(' and %02d/100', $cents) : '') . ' Only';
    }

    private static function words(int $n): string
    {
        $parts = [];
        $scale = 0;
        while ($n > 0) {
            $chunk = $n % 1000;
            if ($chunk > 0) {
                $parts[] = trim(self::hundreds($chunk) . ' ' . self::SCALES[$scale]);
            }
            $n = intdiv($n, 1000);
            $scale++;
        }
        return implode(' ', array_reverse($parts));
    }

    private static function hundreds(int $n): string
    {
        $out = [];
        if ($n >= 100) {
            $out[] = self::ONES[intdiv($n, 100)] . ' Hundred';
            $n %= 100;
        }
        if ($n >= 20) {
            $out[] = self::TENS[intdiv($n, 10)] . ($n % 10 ? '-' . self::ONES[$n % 10] : '');
        } elseif ($n > 0) {
            $out[] = self::ONES[$n];
        }
        return implode(' ', $out);
    }
}
