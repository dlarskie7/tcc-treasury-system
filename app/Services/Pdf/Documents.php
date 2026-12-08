<?php
declare(strict_types=1);

namespace App\Services\Pdf;

use App\Services\NumberWords;

/**
 * Every PDF the system produces. Each method receives the data it prints (already loaded and
 * permission-checked by the controller) and returns the PDF bytes.
 */
final class Documents
{
    /** @param array<string,string> $settings */
    public function __construct(private array $settings, private string $generatedBy)
    {
    }

    private function make(string $title, string $subtitle = '', string $orientation = 'P', array|string $size = 'A4'): TccPdf
    {
        $pdf = new TccPdf($this->settings, $this->generatedBy, $orientation, $size);
        $pdf->setDocTitle($title, $subtitle);
        $pdf->addPage();
        return $pdf;
    }

    private static function money(float $v): string
    {
        return ($v < 0 ? '-' : '') . number_format(abs($v), 2);
    }

    private static function name(array $s): string
    {
        $mi = trim((string) ($s['middle_name'] ?? ''));
        return $s['last_name'] . ', ' . $s['first_name'] . ($mi !== '' ? ' ' . mb_substr($mi, 0, 1) . '.' : '');
    }

    private static function term(array $t): string
    {
        return $t['school_year'] . ' · ' . $t['semester'];
    }

    // ------------------------------------------------------------------ Official Receipt

    /** Half-A4 (landscape A5) Official Receipt. $after = balance summary after this payment. */
    public function receipt(array $p, array $after): string
    {
        $pdf = new TccPdf($this->settings, $this->generatedBy, 'L', 'A5');
        $pdf->setCompact(true);
        $pdf->setMargins(12, 8, 12, 14);
        $pdf->setDocTitle('Official Receipt');
        $pdf->addPage();

        $w = $pdf->contentWidth();
        $y = $pdf->getY();
        // OR number + date box on the right
        $pdf->setFillColor(...TccPdf::LIGHT);
        $pdf->setDrawColor(201, 220, 245);
        $pdf->rect($pdf->leftMargin() + $w - 62, $y - 1, 62, 13, 'DF');
        $pdf->setXY($pdf->leftMargin() + $w - 61, $y);
        $pdf->setTextColor(...TccPdf::MUTED);
        $pdf->setFont('', 7.5);
        $pdf->cell(60, 4, 'OFFICIAL RECEIPT NO.', 0, 2, 'R');
        $pdf->setX($pdf->leftMargin() + $w - 61);
        $pdf->setTextColor(...TccPdf::RED);
        $pdf->setFont('B', 12);
        $pdf->cell(60, 6, $p['or_number'], 0, 0, 'R');

        $pdf->setXY($pdf->leftMargin(), $y);
        $pdf->setTextColor(...TccPdf::MUTED);
        $pdf->setFont('', 8);
        $pdf->cell(22, 5, 'Date');
        $pdf->setTextColor(31, 41, 55);
        $pdf->setFont('B', 9.5);
        $pdf->cell(60, 5, date('F j, Y  g:i A', strtotime($p['paid_at'])), 0, 1);
        $pdf->setTextColor(...TccPdf::MUTED);
        $pdf->setFont('', 8);
        $pdf->cell(22, 5, 'Term');
        $pdf->setTextColor(31, 41, 55);
        $pdf->setFont('B', 9.5);
        $pdf->cell(60, 5, self::term($p), 0, 1);
        $pdf->ln(4);

        $pdf->details([
            'Received from' => self::name($p),
            'Student No.' => $p['student_no'],
            'Course / Year' => $p['course_code'] . ' - ' . $p['year_level'] . (['', 'st', 'nd', 'rd'][(int) $p['year_level']] ?? 'th') . ' Year',
            'Payment for' => $p['fee_name'] ?: 'Account balance (general payment)',
            'Mode' => $p['payment_method'] . ($p['reference_no'] ? '  ·  Ref. ' . $p['reference_no'] : ''),
            'Received by' => $p['cashier_name'],
        ], 2, 25);

        $pdf->ln(2);
        $y = $pdf->getY();
        $pdf->setFillColor(...TccPdf::NAVY);
        $pdf->rect($pdf->leftMargin(), $y, $w, 15, 'F');
        $pdf->setXY($pdf->leftMargin() + 3, $y + 2);
        $pdf->setTextColor(200, 214, 235);
        $pdf->setFont('', 7.5);
        $pdf->cell(110, 4, 'AMOUNT IN WORDS', 0, 2);
        $pdf->setX($pdf->leftMargin() + 3);
        $pdf->setTextColor(255, 255, 255);
        $pdf->setFont('B', 8.8);
        $pdf->cell($w - 60, 6, NumberWords::peso((float) $p['amount']), 0, 0);
        $pdf->setXY($pdf->leftMargin() + $w - 60, $y + 2);
        $pdf->setTextColor(200, 214, 235);
        $pdf->setFont('', 7.5);
        $pdf->cell(57, 4, 'AMOUNT PAID', 0, 2, 'R');
        $pdf->setX($pdf->leftMargin() + $w - 60);
        $pdf->setTextColor(255, 255, 255);
        $pdf->setFont('B', 14);
        $pdf->cell(57, 7, 'PHP ' . self::money((float) $p['amount']), 0, 0, 'R');
        $pdf->setY($y + 18);

        $pdf->setTextColor(...TccPdf::MUTED);
        $pdf->setFont('', 8);
        $line = sprintf('Account for %s after this payment:  Assessed PHP %s   ·   Discounts PHP %s   ·   Total Paid PHP %s   ·   Remaining Balance PHP %s',
            self::term($p), self::money($after['assessed'] + $after['previous']), self::money($after['discount']), self::money($after['paid']), self::money(max(0, $after['balance'])));
        if ($p['status'] === 'void') {
            $line = 'This receipt was VOIDED on ' . date('M j, Y g:i A', strtotime((string) $p['voided_at'])) . ' by ' . $p['voided_by_name'] . '. Reason: ' . $p['void_reason'];
            $pdf->setTextColor(...TccPdf::RED);
        }
        $pdf->multiCell(0, 4, $line);
        if (!empty($p['remarks'])) {
            $pdf->setTextColor(...TccPdf::MUTED);
            $pdf->multiCell(0, 4, 'Remarks: ' . $p['remarks']);
        }

        $pdf->setY($pdf->pageHeight() - 36);
        $pdf->signature('Received by:', $p['cashier_name'], 'Treasury Office', $pdf->leftMargin() + $w - 75, 75);
        $pdf->setXY($pdf->leftMargin(), $pdf->pageHeight() - 24);
        $pdf->note('Keep this receipt. It is your proof of payment for clearance and other transactions.');

        if ($p['status'] === 'void') {
            $pdf->stamp('VOID', TccPdf::RED, 80);
        }
        return $pdf->output();
    }

    // ------------------------------------------------------------------ Statement of Account

    public function statement(array $student, array $term, array $lines, array $summary, array $charges, array $payments): string
    {
        $pdf = $this->make('Statement of Account', self::term($term) . '  ·  As of ' . date('F j, Y'));

        $pdf->details([
            'Student No.' => $student['student_no'],
            'Course' => $student['course_code'] . ' - ' . $student['course_name'],
            'Name' => self::name($student),
            'Year Level' => $student['year_level'] . (['', 'st', 'nd', 'rd'][(int) $student['year_level']] ?? 'th') . ' Year',
        ], 2, 24);
        $pdf->ln(3);

        $bal = $summary['balance'];
        $pdf->figures([
            ['Previous Balance', 'PHP ' . self::money($summary['previous'])],
            ['Assessed (this term)', 'PHP ' . self::money($summary['assessed'])],
            ['Discounts', 'PHP ' . self::money($summary['discount'])],
            ['Payments', 'PHP ' . self::money($summary['paid']), 'green'],
            [$bal > 0 ? 'Balance Due' : ($bal < 0 ? 'Credit / Overpaid' : 'Balance'), 'PHP ' . self::money(abs($bal)), $bal > 0 ? 'red' : 'green'],
        ]);

        $pdf->section('Assessment of Fees');
        $rows = [];
        foreach ($charges as $c) {
            if ($c['status'] !== 'active') {
                continue;
            }
            $rows[] = [
                $c['entry_type'] === 'discount' ? 'Less: ' . $c['description'] : $c['description'],
                $c['entry_type'] === 'discount' ? 'Discount' : ($c['category'] ?? 'Other'),
                ($c['entry_type'] === 'discount' ? '(' . self::money((float) $c['amount']) . ')' : self::money((float) $c['amount'])),
            ];
        }
        if ($rows) {
            $rows[] = ['Net amount assessed for the term', '', self::money($summary['assessed'] - $summary['discount']), '_style' => 'total'];
        }
        $pdf->table([
            ['label' => 'Particulars', 'w' => 0, 'wrap' => true],
            ['label' => 'Category', 'w' => 40],
            ['label' => 'Amount (PHP)', 'w' => 38, 'align' => 'R'],
        ], $rows, 8.6, 'No fees assessed for this term.');

        $pdf->section('Transaction History');
        $rows = [];
        foreach ($lines as $l) {
            $rows[] = [
                $l['date'] === '' ? '' : date('M j, Y', strtotime($l['date'])),
                $l['ref'],
                $l['description'],
                $l['debit'] > 0 ? self::money($l['debit']) : '',
                $l['credit'] > 0 ? self::money($l['credit']) : '',
                self::money($l['balance']),
                '_style' => $l['kind'] === 'forward' ? 'muted' : '',
            ];
        }
        $pdf->table([
            ['label' => 'Date', 'w' => 22],
            ['label' => 'Reference', 'w' => 28],
            ['label' => 'Description', 'w' => 0, 'wrap' => true],
            ['label' => 'Charges', 'w' => 24, 'align' => 'R'],
            ['label' => 'Credits', 'w' => 24, 'align' => 'R'],
            ['label' => 'Balance', 'w' => 25, 'align' => 'R'],
        ], $rows, 8.2);

        $voided = array_filter($payments, static fn($p) => $p['status'] === 'void');
        if ($voided) {
            $pdf->ln(2);
            $pdf->note('Voided receipts (not counted): ' . implode(', ', array_map(static fn($p) => $p['or_number'] . ' (PHP ' . self::money((float) $p['amount']) . ')', $voided)));
        }

        $pdf->ln(8);
        $pdf->ensureSpace(32);
        $pdf->signature('Certified correct:', $this->settings['treasurer_name'] ?? '', $this->settings['treasurer_title'] ?? 'Treasury Office', $pdf->pageWidth() - 15 - 75, 75);
        $pdf->ln(4);
        $pdf->note('This statement reflects the records of the Treasury Office as of the date generated. Please present your Official Receipts for any payment not shown.');
        return $pdf->output();
    }

    // ------------------------------------------------------------------ Clearance certificate

    public function clearance(array $c): string
    {
        $pdf = $this->make('Treasury Clearance', 'Control No. ' . $c['control_no']);
        $revoked = $c['status'] !== 'cleared';
        if (!$revoked) {
            $pdf->stamp('CLEARED', [222, 240, 227], 80);   // light watermark drawn first, under the text
        }

        $pdf->ln(6);
        $pdf->setFont('', 11);
        $pdf->setTextColor(31, 41, 55);
        $pdf->multiCell(0, 6.5, 'TO WHOM IT MAY CONCERN:');
        $pdf->ln(3);
        $body = sprintf(
            'This is to certify that %s, with Student No. %s, a %s student of %s (%s), has settled all financial obligations with the %s of %s for the %s of School Year %s, and is therefore CLEARED by this office as of %s.',
            strtoupper($c['first_name'] . ' ' . ($c['middle_name'] ? mb_substr($c['middle_name'], 0, 1) . '. ' : '') . $c['last_name']),
            $c['student_no'],
            $c['year_level'] . (['', 'st', 'nd', 'rd'][(int) $c['year_level']] ?? 'th') . ' year',
            $c['course_name'],
            $c['course_code'],
            $this->settings['office_name'] ?? 'Treasury Office',
            $this->settings['school_name'] ?? 'Talisay City College',
            $c['semester'],
            $c['school_year'],
            date('F j, Y', strtotime($c['cleared_at']))
        );
        $pdf->multiCell(0, 6.5, $body, 0, 'L');
        $pdf->ln(3);
        $pdf->multiCell(0, 6.5, 'This certification is issued upon the request of the above-named student for whatever legal purpose it may serve.');
        $pdf->ln(8);

        $pdf->details([
            'Control No.' => $c['control_no'],
            'Date Issued' => date('F j, Y g:i A', strtotime($c['cleared_at'])),
            'Verified by' => $c['cleared_by_name'],
            'Status' => $revoked ? 'REVOKED' : 'CLEARED',
        ], 2, 24);

        if ($revoked) {
            $pdf->ln(3);
            $pdf->setTextColor(...TccPdf::RED);
            $pdf->setFont('B', 9);
            $pdf->multiCell(0, 5, 'This clearance was revoked on ' . date('M j, Y g:i A', strtotime((string) $c['revoked_at'])) . '. Reason: ' . $c['revoke_reason']);
        }

        $pdf->ln(18);
        $pdf->signature('Approved:', $this->settings['treasurer_name'] ?? '', $this->settings['treasurer_title'] ?? 'Treasury Office', $pdf->pageWidth() - 15 - 80, 80);
        $pdf->ln(10);
        $pdf->note('Not valid with erasures or alterations. The authenticity of this clearance may be verified with the Treasury Office using the control number above.');

        if ($revoked) {
            $pdf->stamp('REVOKED', TccPdf::RED, 70);
        }
        return $pdf->output();
    }

    // ------------------------------------------------------------------ Reports

    /**
     * Collection report / transaction list.
     * @param array<string, array> $breakdowns title => rows(label, cnt, total)
     */
    public function collectionReport(string $title, string $subtitle, array $payments, array $breakdowns, array $filtersText = []): string
    {
        $pdf = $this->make($title, $subtitle, 'L');
        if ($filtersText) {
            $pdf->note('Filters: ' . implode('  ·  ', $filtersText));
            $pdf->ln(1);
        }
        $posted = array_filter($payments, static fn($p) => $p['status'] === 'posted');
        $voided = array_filter($payments, static fn($p) => $p['status'] === 'void');
        $total = array_sum(array_map(static fn($p) => (float) $p['amount'], $posted));
        $pdf->figures([
            ['Official Receipts Issued', (string) count($payments)],
            ['Posted', (string) count($posted), 'green'],
            ['Voided', (string) count($voided), count($voided) ? 'red' : 'navy'],
            ['Total Collections', 'PHP ' . self::money($total), 'green'],
        ]);

        $rows = [];
        foreach ($payments as $p) {
            $isVoid = $p['status'] === 'void';
            $rows[] = [
                date('M j, Y g:i A', strtotime($p['paid_at'])),
                $p['or_number'],
                $p['student_no'],
                self::name($p),
                $p['course_code'] . ' ' . $p['year_level'],
                $p['fee_name'] ?: 'General',
                $p['payment_method'] . ($p['reference_no'] ? ' ' . $p['reference_no'] : ''),
                $p['cashier_name'],
                $isVoid ? 'VOID' : 'Posted',
                self::money((float) $p['amount']),
                '_style' => $isVoid ? 'strike' : '',
            ];
        }
        if ($rows) {
            $rows[] = ['', '', '', 'TOTAL (posted only)', '', '', '', '', '', self::money($total), '_style' => 'total'];
        }
        $pdf->section('Transactions');
        $pdf->table([
            ['label' => 'Date / Time', 'w' => 31],
            ['label' => 'OR No.', 'w' => 27],
            ['label' => 'Student No.', 'w' => 22],
            ['label' => 'Student Name', 'w' => 0],
            ['label' => 'Course', 'w' => 17],
            ['label' => 'Payment For', 'w' => 34],
            ['label' => 'Mode / Ref.', 'w' => 30],
            ['label' => 'Received By', 'w' => 30],
            ['label' => 'Status', 'w' => 14],
            ['label' => 'Amount', 'w' => 24, 'align' => 'R'],
        ], $rows, 7.6);

        foreach ($breakdowns as $heading => $list) {
            if (!$list) {
                continue;
            }
            $pdf->section($heading);
            $r = [];
            foreach ($list as $b) {
                $r[] = [$b['label'], (string) $b['cnt'], self::money((float) $b['total']), $total > 0 ? number_format((float) $b['total'] / $total * 100, 1) . '%' : '-'];
            }
            $r[] = ['Total', (string) array_sum(array_column($list, 'cnt')), self::money(array_sum(array_map('floatval', array_column($list, 'total')))), '', '_style' => 'total'];
            $pdf->table([
                ['label' => 'Description', 'w' => 0],
                ['label' => 'No. of ORs', 'w' => 30, 'align' => 'R'],
                ['label' => 'Amount (PHP)', 'w' => 40, 'align' => 'R'],
                ['label' => 'Share', 'w' => 25, 'align' => 'R'],
            ], $r, 8.4);
        }

        $pdf->ln(8);
        $pdf->ensureSpace(30);
        $half = ($pdf->contentWidth() - 20) / 2;
        $y = $pdf->getY();
        $pdf->signature('Prepared by:', $this->generatedBy, 'Treasury Office', $pdf->leftMargin(), min(80, $half));
        $pdf->setY($y);
        $pdf->signature('Noted by:', $this->settings['treasurer_name'] ?? '', $this->settings['treasurer_title'] ?? '', $pdf->pageWidth() - 15 - min(80, $half), min(80, $half));
        return $pdf->output();
    }

    /** Student account balances for a term (outstanding balances / clearance roster). */
    public function accountsReport(string $title, array $term, array $accounts, array $totals, array $filtersText = []): string
    {
        $pdf = $this->make($title, self::term($term) . '  ·  As of ' . date('F j, Y g:i A'), 'L');
        if ($filtersText) {
            $pdf->note('Filters: ' . implode('  ·  ', $filtersText));
            $pdf->ln(1);
        }
        $pdf->figures([
            ['Students', (string) (int) ($totals['students'] ?? 0)],
            ['Total Assessed', 'PHP ' . self::money((float) ($totals['assessed'] ?? 0))],
            ['Total Collected', 'PHP ' . self::money((float) ($totals['paid'] ?? 0)), 'green'],
            ['With Balance', (string) (int) ($totals['with_balance'] ?? 0), 'red'],
            ['Receivables', 'PHP ' . self::money((float) ($totals['receivable'] ?? 0)), 'red'],
        ]);

        $rows = [];
        $i = 0;
        foreach ($accounts as $a) {
            $bal = (float) $a['balance'];
            $rows[] = [
                (string) ++$i,
                $a['student_no'],
                self::name($a),
                $a['course_code'] . ' ' . $a['year_level'],
                self::money((float) $a['previous']),
                self::money((float) $a['assessed']),
                self::money((float) $a['discount']),
                self::money((float) $a['paid']),
                self::money($bal),
                $a['clearance_status'] === 'cleared' ? 'Cleared' : ($bal > 0 ? 'With balance' : ((float) $a['assessed'] > 0 ? 'Eligible' : 'Not assessed')),
            ];
        }
        if ($rows) {
            $rows[] = ['', '', 'TOTAL', '', self::money((float) $totals['previous']), self::money((float) $totals['assessed']), self::money((float) $totals['discount']),
                self::money((float) $totals['paid']), self::money((float) $totals['receivable']), '', '_style' => 'total'];
        }
        $pdf->table([
            ['label' => '#', 'w' => 9, 'align' => 'R'],
            ['label' => 'Student No.', 'w' => 24],
            ['label' => 'Student Name', 'w' => 0],
            ['label' => 'Course', 'w' => 20],
            ['label' => 'Prev. Bal.', 'w' => 24, 'align' => 'R'],
            ['label' => 'Assessed', 'w' => 25, 'align' => 'R'],
            ['label' => 'Discounts', 'w' => 23, 'align' => 'R'],
            ['label' => 'Paid', 'w' => 25, 'align' => 'R'],
            ['label' => 'Balance', 'w' => 25, 'align' => 'R'],
            ['label' => 'Status', 'w' => 24],
        ], $rows, 7.8, 'No students match these filters.');
        $pdf->ln(2);
        $pdf->note('Receivables = sum of positive balances (overpayments are not netted). Balance includes unpaid amounts from previous terms.');

        $pdf->ln(6);
        $pdf->ensureSpace(30);
        $y = $pdf->getY();
        $pdf->signature('Prepared by:', $this->generatedBy, 'Treasury Office', $pdf->leftMargin(), 80);
        $pdf->setY($y);
        $pdf->signature('Noted by:', $this->settings['treasurer_name'] ?? '', $this->settings['treasurer_title'] ?? '', $pdf->pageWidth() - 15 - 80, 80);
        return $pdf->output();
    }

    /** Payment history of one student (all terms). */
    public function paymentHistory(array $student, array $payments): string
    {
        $pdf = $this->make('Payment History', self::name($student) . '  ·  ' . $student['student_no']);
        $rows = [];
        $total = 0.0;
        foreach ($payments as $p) {
            $isVoid = $p['status'] === 'void';
            if (!$isVoid) {
                $total += (float) $p['amount'];
            }
            $rows[] = [
                date('M j, Y', strtotime($p['paid_at'])),
                $p['or_number'],
                self::term($p),
                $p['fee_name'] ?: 'General',
                $p['payment_method'],
                $isVoid ? 'VOID' : 'Posted',
                self::money((float) $p['amount']),
                '_style' => $isVoid ? 'strike' : '',
            ];
        }
        if ($rows) {
            $rows[] = ['', '', '', 'TOTAL PAID (posted)', '', '', self::money($total), '_style' => 'total'];
        }
        $pdf->table([
            ['label' => 'Date', 'w' => 22],
            ['label' => 'OR No.', 'w' => 27],
            ['label' => 'Term', 'w' => 38],
            ['label' => 'Payment For', 'w' => 0],
            ['label' => 'Mode', 'w' => 22],
            ['label' => 'Status', 'w' => 14],
            ['label' => 'Amount', 'w' => 24, 'align' => 'R'],
        ], $rows, 8.2, 'No payments recorded yet.');
        return $pdf->output();
    }
}
