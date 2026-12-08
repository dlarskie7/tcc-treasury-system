<?php
declare(strict_types=1);

namespace App\Controllers\Staff;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Charge;
use App\Models\Clearance;
use App\Models\Course;
use App\Models\Ledger;
use App\Models\Payment;
use App\Models\Student;
use App\Models\Term;

/** Student balances / ledgers — used by both panels: {panel}/balances. Read-only here. */
final class BalanceController extends Controller
{
    private Ledger $ledger;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->ledger = new Ledger();
    }

    private function filters(): array
    {
        $f = [
            'q' => $this->request->string('q'),
            'course_id' => $this->request->int('course_id'),
            'year_level' => $this->request->int('year_level'),
            'standing' => $this->request->string('standing'),
        ];
        if (!in_array($f['standing'], ['with_balance', 'paid', 'cleared', 'not_cleared', 'eligible', 'not_assessed'], true)) {
            $f['standing'] = '';
        }
        return array_filter($f, static fn($v) => $v !== '' && $v !== 0);
    }

    public function index(): Response
    {
        $term = $this->selectedTerm();
        if (!$term) {
            return $this->notFound('No school term has been set up yet.');
        }
        $f = $this->filters();
        [$page, $per, $offset] = $this->paging(20);
        $total = $this->ledger->countAccounts($term, $f);
        $order = $this->request->string('sort') === 'balance' ? 'balance' : 'name';
        return $this->view('staff/balances/index', [
            'term' => $term,
            'terms' => (new Term())->allOrdered(),
            'courses' => (new Course())->all('course_code'),
            'filters' => $f,
            'sort' => $order,
            'rows' => $this->ledger->accounts($term, $f, $per, $offset, $order),
            'totals' => $this->ledger->accountTotals($term, $f),
            'page' => $page,
            'pages' => max(1, (int) ceil($total / $per)),
            'total' => $total,
        ], 'Student Balances', 'balances');
    }

    public function show(int $id): Response
    {
        $student = (new Student())->findFull($id);
        if (!$student) {
            return $this->notFound('Student not found');
        }
        $term = $this->selectedTerm();
        $summary = $this->ledger->termSummary($id, $term);
        return $this->view('staff/balances/show', [
            'student' => $student,
            'term' => $term,
            'terms' => (new Term())->forStudent($id),
            'summary' => $summary,
            'outstanding' => $this->ledger->totalOutstanding($id),
            'lines' => $this->ledger->statement($id, $term),
            'charges' => (new Charge())->forStudentTerm($id, (int) $term['term_id']),
            'payments' => (new Payment())->forStudentTerm($id, (int) $term['term_id']),
            'clearance' => (new Clearance())->forStudentTerm($id, (int) $term['term_id']),
            'isTreasury' => $this->isTreasury(),
        ], 'Student Ledger', 'balances');
    }

    /** GET {panel}/balances/{id}/statement — Statement of Account PDF. */
    public function statementPdf(int $id): Response
    {
        $student = (new Student())->findFull($id);
        if (!$student) {
            return $this->notFound('Student not found');
        }
        $term = $this->selectedTerm();
        $bytes = $this->documents()->statement(
            $student, $term,
            $this->ledger->statement($id, $term),
            $this->ledger->termSummary($id, $term),
            (new Charge())->forStudentTerm($id, (int) $term['term_id']),
            (new Payment())->forStudentTerm($id, (int) $term['term_id'])
        );
        return Response::pdf($bytes, 'SOA-' . $student['student_no'] . '.pdf', $this->request->query('download') !== null);
    }

    /** GET {panel}/balances/pdf — the filtered account list as a PDF. */
    public function listPdf(): Response
    {
        $term = $this->selectedTerm();
        if (!$term) {
            return $this->notFound('No school term has been set up yet.');
        }
        $f = $this->filters();
        $rows = $this->ledger->accounts($term, $f, 5000, 0, $this->request->string('sort') === 'balance' ? 'balance' : 'name');
        $text = [];
        $labels = ['with_balance' => 'With balance', 'paid' => 'Fully paid', 'cleared' => 'Cleared', 'not_cleared' => 'Not yet cleared', 'eligible' => 'Eligible for clearance', 'not_assessed' => 'Not assessed'];
        if (!empty($f['standing'])) $text[] = 'Standing: ' . $labels[$f['standing']];
        if (!empty($f['course_id']) && ($c = (new Course())->find((int) $f['course_id']))) $text[] = 'Course: ' . $c['course_code'];
        if (!empty($f['year_level'])) $text[] = 'Year level: ' . $f['year_level'];
        if (!empty($f['q'])) $text[] = 'Search "' . $f['q'] . '"';
        $title = ($f['standing'] ?? '') === 'with_balance' ? 'Outstanding Balances' : 'Student Account Balances';
        $bytes = $this->documents()->accountsReport($title, $term, $rows, $this->ledger->accountTotals($term, $f), $text);
        return Response::pdf($bytes, 'balances-' . date('Ymd') . '.pdf', $this->request->query('download') !== null);
    }
}
