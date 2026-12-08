<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Ledger;
use App\Models\Payment;
use App\Models\Term;
use App\Services\TreasuryService;

/**
 * Transactions (Official Receipts) — used by both panels: {panel}/transactions.
 * Everyone on staff can look and print; only Treasury personnel can void (see routes).
 */
final class TransactionController extends Controller
{
    private Payment $payments;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->payments = new Payment();
    }

    /** The filters from the query string (only known keys, validated). */
    private function filters(): array
    {
        $f = [
            'q' => $this->request->string('q'),
            'from' => $this->date('from') ?? '',
            'to' => $this->date('to') ?? '',
            'method' => $this->request->string('method'),
            'status' => $this->request->string('status'),
            'term_id' => $this->request->int('term_id'),
            'cashier' => $this->request->int('cashier'),
        ];
        return array_filter($f, static fn($v) => $v !== '' && $v !== 0);
    }

    public function index(): Response
    {
        $f = $this->filters();
        [$page, $per, $offset] = $this->paging(20);
        $summary = $this->payments->summary($f);
        return $this->view('staff/transactions/index', [
            'filters' => $f,
            'rows' => $this->payments->page($f, $per, $offset),
            'summary' => $summary,
            'page' => $page,
            'pages' => max(1, (int) ceil($summary['count'] / $per)),
            'terms' => (new Term())->allOrdered(),
            'cashiers' => $this->payments->cashiers(),
            'methods' => Payment::METHODS,
        ], 'Transactions', 'transactions');
    }

    public function show(int $id): Response
    {
        $p = $this->payments->findFull($id);
        if (!$p) {
            return $this->notFound('Receipt not found');
        }
        $term = (new Term())->find((int) $p['term_id']);
        return $this->view('staff/transactions/show', [
            'p' => $p,
            'after' => (new Ledger())->termSummary((int) $p['student_id'], $term),
            'canVoid' => $this->isTreasury() && $p['status'] === 'posted',
        ], 'Receipt ' . $p['or_number'], 'transactions');
    }

    /** GET {panel}/transactions/{id}/pdf — the Official Receipt (?download=1 saves it). */
    public function receiptPdf(int $id): Response
    {
        $p = $this->payments->findFull($id);
        if (!$p) {
            return $this->notFound('Receipt not found');
        }
        $term = (new Term())->find((int) $p['term_id']);
        $bytes = $this->documents()->receipt($p, (new Ledger())->termSummary((int) $p['student_id'], $term));
        return Response::pdf($bytes, $p['or_number'] . '.pdf', $this->request->query('download') !== null);
    }

    /** GET {panel}/transactions/pdf — the filtered list as a collection report. */
    public function listPdf(): Response
    {
        $f = $this->filters();
        $rows = $this->payments->listAll($f);
        $from = $f['from'] ?? '';
        $to = $f['to'] ?? '';
        $subtitle = $from || $to
            ? ($from ? date('F j, Y', strtotime($from)) : 'Beginning') . '  to  ' . ($to ? date('F j, Y', strtotime($to)) : date('F j, Y'))
            : 'All dates';

        $text = [];
        if (!empty($f['q'])) $text[] = 'Search "' . $f['q'] . '"';
        if (!empty($f['method'])) $text[] = 'Mode: ' . $f['method'];
        if (!empty($f['status'])) $text[] = 'Status: ' . ($f['status'] === 'void' ? 'Voided' : 'Posted');
        if (!empty($f['term_id']) && ($t = (new Term())->find((int) $f['term_id']))) $text[] = 'Term: ' . term_label($t);

        $bytes = $this->documents()->collectionReport('Transaction List', $subtitle, $rows, [], $text);
        return Response::pdf($bytes, 'transactions-' . date('Ymd') . '.pdf', $this->request->query('download') !== null);
    }

    /** POST treasury/transactions/{id}/void — only Treasury personnel (route group), reason required. */
    public function void(int $id): Response
    {
        $p = $this->payments->findFull($id);
        if (!$p) {
            return $this->notFound('Receipt not found');
        }
        if ($p['status'] !== 'posted') {
            return $this->redirectWith('treasury/transactions/' . $id, 'This receipt is already voided.', 'error');
        }
        $reason = mb_substr($this->request->string('reason'), 0, 250);
        if (mb_strlen($reason) < 5) {
            return $this->redirectWith('treasury/transactions/' . $id, 'Please give a reason (at least 5 characters) for voiding the receipt.', 'error');
        }
        $notes = (new TreasuryService())->voidPayment($p, $reason, $this->auth->id());
        $this->log('void_payment', sprintf('Voided %s (PHP %s) of %s — %s', $p['or_number'], number_format((float) $p['amount'], 2), $p['student_no'], $reason));
        return $this->redirectWith('treasury/transactions/' . $id, 'Receipt ' . $p['or_number'] . ' was voided.' . ($notes ? ' ' . implode(' ', $notes) : ''));
    }
}
