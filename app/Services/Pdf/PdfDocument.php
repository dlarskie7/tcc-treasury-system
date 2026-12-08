<?php
declare(strict_types=1);

namespace App\Services\Pdf;

/**
 * A small, dependency-free PDF writer (no Composer, no extensions beyond zlib).
 *
 * Works in millimetres with a text cursor, like FPDF: setFont(), cell(), multiCell(), ln(), line(), rect(), image().
 * Uses the built-in Helvetica fonts (WinAnsi encoding) and embeds JPEG images directly.
 * Subclasses override header() / footer() to draw on every page. "{nb}" is replaced with the page count.
 */
class PdfDocument
{
    protected const K = 72 / 25.4; // points per millimetre

    protected float $pageW;
    protected float $pageH;
    protected float $lMargin = 15;
    protected float $rMargin = 15;
    protected float $tMargin = 15;
    protected float $bMargin = 18;
    protected float $x = 15;
    protected float $y = 15;
    protected float $lastH = 5;

    protected array $pages = [];
    protected int $page = 0;
    protected bool $inHeaderFooter = false;

    protected string $fontKey = 'F1';
    protected string $fontStyle = '';
    protected float $fontSize = 10;
    protected array $usedFonts = [];
    protected array $images = [];

    protected string $textColor = '0 g';
    protected string $fillColor = '1 g';
    protected string $drawColor = '0 G';
    protected float $lineWidth = 0.2;

    protected string $title = '';

    /** Fonts: style => [PDF base font name, object key]. */
    private const FONTS = [
        ''   => ['Helvetica', 'F1'],
        'B'  => ['Helvetica-Bold', 'F2'],
        'I'  => ['Helvetica-Oblique', 'F3'],
        'BI' => ['Helvetica-BoldOblique', 'F4'],
    ];

    /** @param array{0:float,1:float}|string $size 'A4', 'Letter', 'Legal' or [w, h] in mm */
    public function __construct(string $orientation = 'P', array|string $size = 'A4')
    {
        $sizes = ['A4' => [210, 297], 'Letter' => [215.9, 279.4], 'Legal' => [215.9, 355.6], 'A5' => [148, 210]];
        [$w, $h] = is_array($size) ? $size : ($sizes[$size] ?? $sizes['A4']);
        if (strtoupper($orientation) === 'L') {
            [$w, $h] = [max($w, $h), min($w, $h)];
        } else {
            [$w, $h] = [min($w, $h), max($w, $h)];
        }
        $this->pageW = $w;
        $this->pageH = $h;
    }

    // ------------------------------------------------------------------ page setup

    public function setMargins(float $left, float $top, ?float $right = null, ?float $bottom = null): void
    {
        $this->lMargin = $left;
        $this->tMargin = $top;
        $this->rMargin = $right ?? $left;
        if ($bottom !== null) {
            $this->bMargin = $bottom;
        }
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function addPage(): void
    {
        if ($this->page > 0 && !$this->inHeaderFooter) {
            $this->inHeaderFooter = true;
            $this->footer();
            $this->inHeaderFooter = false;
        }
        $this->page++;
        $this->pages[$this->page] = '';
        $this->x = $this->lMargin;
        $this->y = $this->tMargin;
        // restore the graphic state on the new page
        $this->out(sprintf('%.2F w', $this->lineWidth * self::K));
        $this->out($this->drawColor);
        $this->out($this->fillColor);
        $font = [$this->fontStyle, $this->fontSize];
        $this->inHeaderFooter = true;
        $this->header();
        $this->inHeaderFooter = false;
        $this->setFont($font[0], $font[1]);
    }

    /** Drawn at the top of every page (override). */
    protected function header(): void
    {
    }

    /** Drawn at the bottom of every page (override). */
    protected function footer(): void
    {
    }

    public function pageNo(): int { return $this->page; }
    public function getX(): float { return $this->x; }
    public function getY(): float { return $this->y; }
    public function setX(float $x): void { $this->x = $x >= 0 ? $x : $this->pageW + $x; }
    public function setY(float $y): void { $this->x = $this->lMargin; $this->y = $y >= 0 ? $y : $this->pageH + $y; }
    public function setXY(float $x, float $y): void { $this->setY($y); $this->setX($x); }
    public function pageWidth(): float { return $this->pageW; }
    public function pageHeight(): float { return $this->pageH; }
    public function contentWidth(): float { return $this->pageW - $this->lMargin - $this->rMargin; }
    public function leftMargin(): float { return $this->lMargin; }

    /** Space left on the page before the bottom margin. */
    public function spaceLeft(): float
    {
        return $this->pageH - $this->bMargin - $this->y;
    }

    /** Starts a new page when less than $h mm is left. Returns true when it did. */
    public function ensureSpace(float $h): bool
    {
        if ($this->y + $h > $this->pageH - $this->bMargin && !$this->inHeaderFooter) {
            $this->addPage();
            return true;
        }
        return false;
    }

    // ------------------------------------------------------------------ styling

    public function setFont(string $style = '', float $size = 0): void
    {
        $style = strtoupper(str_replace('U', '', $style));
        if (!isset(self::FONTS[$style])) {
            $style = '';
        }
        $this->fontStyle = $style;
        if ($size > 0) {
            $this->fontSize = $size;
        }
        $this->fontKey = self::FONTS[$style][1];
        $this->usedFonts[$style] = true;
        if ($this->page > 0) {
            $this->out(sprintf('BT /%s %.2F Tf ET', $this->fontKey, $this->fontSize));
        }
    }

    public function setFontSize(float $size): void
    {
        $this->setFont($this->fontStyle, $size);
    }

    public function setTextColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->textColor = $this->color($r, $g, $b, false);
    }

    public function setFillColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->fillColor = $this->color($r, $g, $b, false);
        if ($this->page > 0) {
            $this->out($this->fillColor);
        }
    }

    public function setDrawColor(int $r, ?int $g = null, ?int $b = null): void
    {
        $this->drawColor = $this->color($r, $g, $b, true);
        if ($this->page > 0) {
            $this->out($this->drawColor);
        }
    }

    public function setLineWidth(float $w): void
    {
        $this->lineWidth = $w;
        if ($this->page > 0) {
            $this->out(sprintf('%.2F w', $w * self::K));
        }
    }

    private function color(int $r, ?int $g, ?int $b, bool $stroke): string
    {
        if ($g === null) {
            return sprintf('%.3F %s', $r / 255, $stroke ? 'G' : 'g');
        }
        return sprintf('%.3F %.3F %.3F %s', $r / 255, $g / 255, $b / 255, $stroke ? 'RG' : 'rg');
    }

    // ------------------------------------------------------------------ text

    /** Width of a string in mm in the current font. */
    public function stringWidth(string $s): float
    {
        $widths = FontMetrics::widths($this->fontStyle);
        $w = 0;
        $s = $this->encode($s);
        $len = strlen($s);
        for ($i = 0; $i < $len; $i++) {
            $w += $widths[ord($s[$i])] ?? 556;
        }
        return $w * $this->fontSize / 1000 / self::K;
    }

    /** Text with its baseline at (x, y). */
    public function text(float $x, float $y, string $txt): void
    {
        $this->out(sprintf('q BT %s /%s %.2F Tf %.2F %.2F Td (%s) Tj ET Q',
            $this->textColor, $this->fontKey, $this->fontSize, $x * self::K, ($this->pageH - $y) * self::K, $this->escape($this->encode($txt))));
    }

    /** Text rotated by $angle degrees around (x, y) — used for the VOID / watermark stamp. */
    public function rotatedText(float $x, float $y, string $txt, float $angle): void
    {
        $a = deg2rad($angle);
        $c = cos($a);
        $s = sin($a);
        $this->out(sprintf('q BT %s /%s %.2F Tf %.5F %.5F %.5F %.5F %.2F %.2F Tm (%s) Tj ET Q',
            $this->textColor, $this->fontKey, $this->fontSize, $c, $s, -$s, $c, $x * self::K, ($this->pageH - $y) * self::K, $this->escape($this->encode($txt))));
    }

    /**
     * A box of width $w (0 = to the right margin) and height $h with one line of text.
     * $border: 0, 1 (frame) or any of 'LTRB'. $ln: 0 = cursor to the right, 1 = next line, 2 = below.
     * $align: 'L', 'C' or 'R'. Text that does not fit is shortened with "...".
     */
    public function cell(float $w, float $h = 0, string $txt = '', int|string $border = 0, int $ln = 0, string $align = 'L', bool $fill = false): void
    {
        if ($h <= 0) {
            $h = $this->fontSize / self::K * 1.4;
        }
        if ($this->y + $h > $this->pageH - $this->bMargin && !$this->inHeaderFooter) {
            $x = $this->x;
            $this->addPage();
            $this->x = $x;
        }
        if ($w == 0) {
            $w = $this->pageW - $this->rMargin - $this->x;
        }
        $k = self::K;
        $ops = '';
        if ($fill || $border === 1 || $border === '1') {
            $op = $fill ? (($border === 1 || $border === '1') ? 'B' : 'f') : 'S';
            $ops .= sprintf('%.2F %.2F %.2F %.2F re %s ', $this->x * $k, ($this->pageH - $this->y) * $k, $w * $k, -$h * $k, $op);
        }
        if (is_string($border) && $border !== '1' && $border !== '0') {
            $x = $this->x;
            $y = $this->y;
            if (str_contains($border, 'L')) $ops .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->pageH - $y) * $k, $x * $k, ($this->pageH - ($y + $h)) * $k);
            if (str_contains($border, 'T')) $ops .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->pageH - $y) * $k, ($x + $w) * $k, ($this->pageH - $y) * $k);
            if (str_contains($border, 'R')) $ops .= sprintf('%.2F %.2F m %.2F %.2F l S ', ($x + $w) * $k, ($this->pageH - $y) * $k, ($x + $w) * $k, ($this->pageH - ($y + $h)) * $k);
            if (str_contains($border, 'B')) $ops .= sprintf('%.2F %.2F m %.2F %.2F l S ', $x * $k, ($this->pageH - ($y + $h)) * $k, ($x + $w) * $k, ($this->pageH - ($y + $h)) * $k);
        }
        if ($txt !== '') {
            $pad = 1.2;
            $txt = $this->fit($txt, $w - 2 * $pad);
            $tw = $this->stringWidth($txt);
            $dx = match (strtoupper($align)) {
                'R' => $w - $pad - $tw,
                'C' => ($w - $tw) / 2,
                default => $pad,
            };
            $baseline = $this->y + 0.5 * $h + 0.3 * $this->fontSize / $k;
            $ops .= sprintf('q BT %s /%s %.2F Tf %.2F %.2F Td (%s) Tj ET Q',
                $this->textColor, $this->fontKey, $this->fontSize, ($this->x + $dx) * $k, ($this->pageH - $baseline) * $k, $this->escape($this->encode($txt)));
        }
        if ($ops !== '') {
            $this->out(trim($ops));
        }
        $this->lastH = $h;
        if ($ln > 0) {
            $this->y += $h;
            if ($ln === 1) {
                $this->x = $this->lMargin;
            }
        } else {
            $this->x += $w;
        }
    }

    /** Text wrapped inside width $w, one cell of height $h per line. */
    public function multiCell(float $w, float $h, string $txt, int|string $border = 0, string $align = 'L', bool $fill = false): void
    {
        if ($w == 0) {
            $w = $this->pageW - $this->rMargin - $this->x;
        }
        $x = $this->x;
        $lines = $this->wrap($txt, $w - 2.4);
        $n = count($lines);
        foreach ($lines as $i => $line) {
            $b = 0;
            if ($border === 1 || $border === '1') {
                $b = ($n === 1 ? 'LTRB' : ($i === 0 ? 'LTR' : ($i === $n - 1 ? 'LRB' : 'LR')));
            }
            $this->x = $x;
            $this->cell($w, $h, $line, $b, 2, $align, $fill);
        }
        $this->x = $this->lMargin;
    }

    /** Splits text into lines no wider than $maxW (mm). Keeps explicit line breaks. @return string[] */
    public function wrap(string $txt, float $maxW): array
    {
        $out = [];
        foreach (preg_split('/\r\n|\r|\n/', $txt) as $para) {
            $line = '';
            foreach (preg_split('/\s+/', trim($para)) ?: [] as $word) {
                if ($word === '') {
                    continue;
                }
                // a single word wider than the box is cut into pieces
                while ($this->stringWidth($word) > $maxW && mb_strlen($word) > 1) {
                    if ($line !== '') {
                        $out[] = $line;
                        $line = '';
                    }
                    $cut = mb_strlen($word) - 1;
                    while ($cut > 1 && $this->stringWidth(mb_substr($word, 0, $cut)) > $maxW) {
                        $cut--;
                    }
                    $out[] = mb_substr($word, 0, $cut);
                    $word = mb_substr($word, $cut);
                }
                if ($line === '') {
                    $line = $word;
                } elseif ($this->stringWidth($line . ' ' . $word) <= $maxW) {
                    $line .= ' ' . $word;
                } else {
                    $out[] = $line;
                    $line = $word;
                }
            }
            $out[] = $line;
        }
        return $out;
    }

    /** Number of lines $txt needs in a box of width $w. */
    public function lineCount(string $txt, float $w): int
    {
        return count($this->wrap($txt, $w - 2.4));
    }

    public function ln(?float $h = null): void
    {
        $this->x = $this->lMargin;
        $this->y += $h ?? $this->lastH;
    }

    private function fit(string $txt, float $maxW): string
    {
        if ($this->stringWidth($txt) <= $maxW) {
            return $txt;
        }
        while (mb_strlen($txt) > 1 && $this->stringWidth($txt . '...') > $maxW) {
            $txt = mb_substr($txt, 0, -1);
        }
        return rtrim($txt) . '...';
    }

    // ------------------------------------------------------------------ graphics

    public function line(float $x1, float $y1, float $x2, float $y2): void
    {
        $k = self::K;
        $this->out(sprintf('%.2F %.2F m %.2F %.2F l S', $x1 * $k, ($this->pageH - $y1) * $k, $x2 * $k, ($this->pageH - $y2) * $k));
    }

    /** $style: 'D' outline, 'F' fill, 'DF' both. */
    public function rect(float $x, float $y, float $w, float $h, string $style = 'D'): void
    {
        $op = match (strtoupper($style)) { 'F' => 'f', 'DF', 'FD' => 'B', default => 'S' };
        $k = self::K;
        $this->out(sprintf('%.2F %.2F %.2F %.2F re %s', $x * $k, ($this->pageH - $y) * $k, $w * $k, -$h * $k, $op));
    }

    /** Embeds a JPEG at (x, y) with width $w (height keeps the aspect ratio when $h = 0). */
    public function image(string $file, float $x, float $y, float $w, float $h = 0): void
    {
        if (!is_file($file)) {
            return;
        }
        if (!isset($this->images[$file])) {
            $info = @getimagesize($file);
            if (!$info || $info[2] !== IMAGETYPE_JPEG) {
                return;
            }
            $channels = $info['channels'] ?? 3;
            $this->images[$file] = [
                'n' => count($this->images) + 1,
                'w' => $info[0],
                'h' => $info[1],
                'cs' => $channels === 4 ? 'DeviceCMYK' : ($channels === 1 ? 'DeviceGray' : 'DeviceRGB'),
                'bpc' => $info['bits'] ?? 8,
                'data' => (string) file_get_contents($file),
            ];
        }
        $img = $this->images[$file];
        if ($h <= 0) {
            $h = $w * $img['h'] / $img['w'];
        }
        $k = self::K;
        $this->out(sprintf('q %.2F 0 0 %.2F %.2F %.2F cm /Im%d Do Q', $w * $k, $h * $k, $x * $k, ($this->pageH - ($y + $h)) * $k, $img['n']));
    }

    // ------------------------------------------------------------------ output

    /** The finished PDF as a string. */
    public function output(): string
    {
        if ($this->page === 0) {
            $this->addPage();
        }
        $this->inHeaderFooter = true;
        $this->footer();
        $this->inHeaderFooter = false;

        $nb = (string) $this->page;
        $objects = [];   // number => body
        $next = 3;       // 1 = catalog, 2 = pages tree

        $fontObj = [];
        foreach (self::FONTS as $style => [$name, $key]) {
            $fontObj[$key] = $next;
            $objects[$next++] = "<< /Type /Font /Subtype /Type1 /BaseFont /$name /Encoding /WinAnsiEncoding >>";
        }
        $imgObj = [];
        foreach ($this->images as $img) {
            $decode = $img['cs'] === 'DeviceCMYK' ? ' /Decode [1 0 1 0 1 0 1 0]' : '';
            $imgObj[$img['n']] = $next;
            $objects[$next++] = sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace /%s /BitsPerComponent %d /Filter /DCTDecode%s /Length %d >>\nstream\n%s\nendstream",
                $img['w'], $img['h'], $img['cs'], $img['bpc'], $decode, strlen($img['data']), $img['data']);
        }

        $fontsDict = '';
        foreach ($fontObj as $key => $n) {
            $fontsDict .= "/$key $n 0 R ";
        }
        $xobjDict = '';
        foreach ($imgObj as $i => $n) {
            $xobjDict .= "/Im$i $n 0 R ";
        }
        $resources = $next;
        $objects[$next++] = "<< /ProcSet [/PDF /Text /ImageC /ImageB] /Font << $fontsDict>>" . ($xobjDict !== '' ? " /XObject << $xobjDict>>" : '') . ' >>';

        $kids = [];
        $wPt = $this->pageW * self::K;
        $hPt = $this->pageH * self::K;
        foreach ($this->pages as $content) {
            $content = str_replace('{nb}', $nb, $content);
            $filter = '';
            if (function_exists('gzcompress')) {
                $content = gzcompress($content);
                $filter = ' /Filter /FlateDecode';
            }
            $contentObj = $next++;
            $objects[$contentObj] = "<<$filter /Length " . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
            $pageObj = $next++;
            $objects[$pageObj] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2F %.2F] /Resources %d 0 R /Contents %d 0 R >>', $wPt, $hPt, $resources, $contentObj);
            $kids[] = "$pageObj 0 R";
        }
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R /OpenAction [' . explode(' ', $kids[0])[0] . ' 0 R /FitH null] >>';
        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        $info = $next++;
        $objects[$info] = sprintf('<< /Title (%s) /Producer (TCC Treasury System) /CreationDate (D:%s) >>',
            $this->escape($this->encode($this->title)), date('YmdHis'));

        ksort($objects);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $n => $body) {
            $offsets[$n] = strlen($pdf);
            $pdf .= "$n 0 obj\n$body\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 $count\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size $count /Root 1 0 R /Info $info 0 R >>\nstartxref\n$xref\n%%EOF\n";
        return $pdf;
    }

    // ------------------------------------------------------------------ internals

    protected function out(string $s): void
    {
        if ($this->page > 0) {
            $this->pages[$this->page] .= $s . "\n";
        }
    }

    /** UTF-8 → Windows-1252 (what the built-in fonts understand). The peso sign becomes "PHP ". */
    protected function encode(string $s): string
    {
        $s = str_replace('₱', 'PHP ', $s);
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
        return $converted === false ? preg_replace('/[^\x20-\x7E]/', '?', $s) : $converted;
    }

    private function escape(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', '\\r'], $s);
    }
}
