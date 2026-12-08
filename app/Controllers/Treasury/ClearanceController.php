<?php
declare(strict_types=1);

namespace App\Controllers\Treasury;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Clearance;
use App\Models\Course;
use App\Models\Ledger;
use App\Models\Student;
use App\Models\Term;
use App\Services\TreasuryService;

/**
 * Clearance verification: the roster for a term, with who is eligible, who is cleared, and who is blocked by a balance.
 *
 *   GET  treasury/clearance                    roster (?term=, ?standing=, ?q=)
 *   POST treasury/clearance/issue              issue a clearance for one student
 *   POST treasury/clearance/issue-eligible     issue for every eligible student shown by the filters
 *   POST treasury/clearance/{id}/revoke        revoke (reason required)
 *   GET  treasury/clearance/{id}/pdf           the certificate
 */
final class ClearanceController extends Controller
{
    public function index(): Response
    {
        $term = $this->selectedTerm();
        if (!$term) {
            return $this->notFound('No school term has been set up yet.');
        }
        $ledger = new Ledger();
        $f = array_filter([
            'q' => $this->request->string('q'),
            'course_id' => $this->request->int('course_id'),
            'year_level' => $this->request->int('year_level'),
            'standing' => in_array($this->request->string('standing'), ['eligible', 'cleared', 'with_balance', 'not_assessed', 'not_cleared'], true) ? $this->request->string('standing') : 'eligible',
        ], static fn($v) => $v !== '' && $v !== 0);
        [$page, $per, $offset] = $this->paging(20);
        $total = $ledger->countAccounts($term, $f);
        return $this->view('treasury/clearance/index', [
            'term' => $term,
            'terms' => (new Term())->allOrdered(),
            'courses' => (new Course())->all('course_code'),
            'filters' => $f,
            'rows' => $ledger->accounts($term, $f, $per, $offset),
            'page' => $page, 'pages' => max(1, (int) ceil($total / $per)), 'total' => $total,
            'eligibleCount' => $ledger->countAccounts($term, ['standing' => 'eligible']),
            'clearedCount' => (new Clearance())->countForTerm((int) $term['term_id']),
        ], 'Clearance Verification', 'clearance');
    }

    public function issue(): Response
    {
        $student = (new Student())->findFull($this->request->int('student_id'));
        $term = (new Term())->find($this->request->int('term_id'));
        $back = $this->request->string('back') === 'ledger' && $student
            ? 'treasury/balances/' . $student['student_id'] . '?term=' . $this->request->int('term_id')
            : 'treasury/clearance?term=' . $this->request->int('term_id');
        if (!$student || !$term) {
            return $this->redirectWith('treasury/clearance', 'Student or term not found.', 'error');
        }
        $r = (new TreasuryService())->issueClearance($student, $term, $this->auth->id());
        if ($r['ok']) {
            $this->log('issue_clearance', student_name($student) . ' (' . $student['student_no'] . ') — ' . term_label($term));
        }
        return $this->redirectWith($back, $r['message'], $r['ok'] ? 'success' : 'error');
    }

    public function issueEligible(): Response
    {
        $term = (new Term())->find($this->request->int('term_id'));
        if (!$term) {
            return $this->redirectWith('treasury/clearance', 'Term not found.', 'error');
        }
        $f = array_filter([
            'standing' => 'eligible',
            'course_id' => $this->request->int('course_id'),
            'year_level' => $this->request->int('year_level'),
            'q' => $this->request->string('q'),
        ], static fn($v) => $v !== '' && $v !== 0);
        $service = new TreasuryService();
        $students = new Student();
        $done = 0;
        foreach ((new Ledger())->accounts($term, $f, 1000) as $row) {
            $s = $students->findFull((int) $row['student_id']);
            if ($s && $service->issueClearance($s, $term, $this->auth->id())['ok']) {
                $done++;
            }
        }
        $this->log('issue_clearance', "Issued $done clearance(s) in one go for " . term_label($term));
        return $this->redirectWith('treasury/clearance?term=' . $term['term_id'], $done > 0 ? "$done clearance(s) issued." : 'There were no eligible students to clear.', $done > 0 ? 'success' : 'error');
    }

    public function revoke(int $id): Response
    {
        $c = (new Clearance())->findFull($id);
        if (!$c) {
            return $this->notFound('Clearance not found');
        }
        $back = 'treasury/clearance?term=' . $c['term_id'] . '&standing=cleared';
        $reason = mb_substr($this->request->string('reason'), 0, 250);
        if (mb_strlen($reason) < 5) {
            return $this->redirectWith($back, 'Please give a reason (at least 5 characters) for revoking.', 'error');
        }
        if ($c['status'] !== 'cleared') {
            return $this->redirectWith($back, 'That clearance is already revoked.', 'error');
        }
        (new TreasuryService())->revokeClearance($c, $reason, $this->auth->id());
        $this->log('revoke_clearance', $c['control_no'] . ' — ' . $reason);
        return $this->redirectWith($back, 'Clearance ' . $c['control_no'] . ' was revoked.');
    }

    public function pdf(int $id): Response
    {
        $c = (new Clearance())->findFull($id);
        if (!$c) {
            return $this->notFound('Clearance not found');
        }
        return Response::pdf($this->documents()->clearance($c), $c['control_no'] . '.pdf', $this->request->query('download') !== null);
    }
}
