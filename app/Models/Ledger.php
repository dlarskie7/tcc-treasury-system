<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Student account balances, computed from charges and payments (nothing is stored twice, so a balance can never drift).
 *
 *   balance for a term  = previous balance (all earlier terms) + assessed − discounts − payments (posted only)
 */
final class Ledger extends Model
{
    /** @return array{assessed:float,discount:float,paid:float,previous:float,balance:float} */
    public function termSummary(int $studentId, array $term): array
    {
        $row = $this->fetchOne(
            "SELECT
               (SELECT COALESCE(SUM(amount), 0) FROM charges WHERE student_id = ? AND term_id = ? AND status = 'active' AND entry_type = 'assessment') AS assessed,
               (SELECT COALESCE(SUM(amount), 0) FROM charges WHERE student_id = ? AND term_id = ? AND status = 'active' AND entry_type = 'discount') AS discount,
               (SELECT COALESCE(SUM(amount), 0) FROM payments WHERE student_id = ? AND term_id = ? AND status = 'posted') AS paid",
            [$studentId, $term['term_id'], $studentId, $term['term_id'], $studentId, $term['term_id']]
        );
        $previous = $this->balanceBefore($studentId, (int) $term['sort_key']);
        $assessed = (float) $row['assessed'];
        $discount = (float) $row['discount'];
        $paid = (float) $row['paid'];
        return [
            'assessed' => $assessed,
            'discount' => $discount,
            'paid' => $paid,
            'previous' => $previous,
            'balance' => round($previous + $assessed - $discount - $paid, 2),
        ];
    }

    /** What is still owed from all terms before $sortKey. */
    public function balanceBefore(int $studentId, int $sortKey): float
    {
        return round((float) $this->scalar(
            "SELECT COALESCE(SUM(x.amt), 0) FROM (
               SELECT CASE WHEN c.entry_type = 'assessment' THEN c.amount ELSE -c.amount END AS amt
               FROM charges c JOIN terms t ON t.term_id = c.term_id
               WHERE c.student_id = ? AND c.status = 'active' AND t.sort_key < ?
               UNION ALL
               SELECT -p.amount FROM payments p JOIN terms t ON t.term_id = p.term_id
               WHERE p.student_id = ? AND p.status = 'posted' AND t.sort_key < ?
             ) x",
            [$studentId, $sortKey, $studentId, $sortKey]
        ), 2);
    }

    /** Everything the student owes across all terms. */
    public function totalOutstanding(int $studentId): float
    {
        return $this->balanceBefore($studentId, PHP_INT_MAX >> 1);
    }

    /**
     * Statement lines for a term in date order with a running balance (starts with the balance brought forward).
     * @return array<int, array{date:string, ref:string, description:string, debit:float, credit:float, balance:float, kind:string}>
     */
    public function statement(int $studentId, array $term): array
    {
        $prev = $this->balanceBefore($studentId, (int) $term['sort_key']);
        $rows = $this->fetchAll(
            "SELECT * FROM (
               SELECT c.created_at AS dt, CONCAT('CH-', LPAD(c.charge_id, 6, '0')) AS ref, c.description,
                      CASE WHEN c.entry_type = 'assessment' THEN c.amount ELSE 0 END AS debit,
                      CASE WHEN c.entry_type = 'discount' THEN c.amount ELSE 0 END AS credit,
                      c.entry_type AS kind, 1 AS ord, c.charge_id AS id
               FROM charges c WHERE c.student_id = ? AND c.term_id = ? AND c.status = 'active'
               UNION ALL
               SELECT p.paid_at, p.or_number,
                      CONCAT('Payment', CASE WHEN f.fee_name IS NULL THEN '' ELSE CONCAT(' - ', f.fee_name) END, ' (', p.payment_method, ')'),
                      0, p.amount, 'payment', 2, p.payment_id
               FROM payments p LEFT JOIN fee_types f ON f.fee_id = p.fee_id
               WHERE p.student_id = ? AND p.term_id = ? AND p.status = 'posted'
             ) x ORDER BY dt, ord, id",
            [$studentId, $term['term_id'], $studentId, $term['term_id']]
        );

        $lines = [[
            'date' => '', 'ref' => '', 'description' => 'Balance brought forward from previous terms',
            'debit' => 0.0, 'credit' => 0.0, 'balance' => $prev, 'kind' => 'forward',
        ]];
        $running = $prev;
        foreach ($rows as $r) {
            $running = round($running + (float) $r['debit'] - (float) $r['credit'], 2);
            $lines[] = [
                'date' => $r['dt'], 'ref' => $r['ref'], 'description' => $r['description'],
                'debit' => (float) $r['debit'], 'credit' => (float) $r['credit'], 'balance' => $running, 'kind' => $r['kind'],
            ];
        }
        return $lines;
    }

    /** Inner query: one row per student with the term's figures (filters applied in the outer query). */
    private function accountsSql(array $term): array
    {
        $sql = "SELECT s.student_id, s.student_no, s.first_name, s.middle_name, s.last_name, s.year_level, s.course_id, s.user_id,
                       c.course_code, u.status AS account_status,
                       COALESCE(ch.assessed, 0) AS assessed, COALESCE(ch.discount, 0) AS discount,
                       COALESCE(pm.paid, 0) AS paid, COALESCE(pv.prev, 0) AS previous,
                       ROUND(COALESCE(pv.prev, 0) + COALESCE(ch.assessed, 0) - COALESCE(ch.discount, 0) - COALESCE(pm.paid, 0), 2) AS balance,
                       cl.clearance_id, cl.status AS clearance_status, cl.control_no
                FROM students s
                JOIN courses c ON c.course_id = s.course_id
                JOIN users u ON u.user_id = s.user_id
                LEFT JOIN (SELECT student_id,
                                  SUM(CASE WHEN entry_type = 'assessment' THEN amount ELSE 0 END) AS assessed,
                                  SUM(CASE WHEN entry_type = 'discount' THEN amount ELSE 0 END) AS discount
                           FROM charges WHERE term_id = ? AND status = 'active' GROUP BY student_id) ch ON ch.student_id = s.student_id
                LEFT JOIN (SELECT student_id, SUM(amount) AS paid FROM payments WHERE term_id = ? AND status = 'posted' GROUP BY student_id) pm
                       ON pm.student_id = s.student_id
                LEFT JOIN (SELECT x.student_id, SUM(x.amt) AS prev FROM (
                              SELECT c2.student_id, CASE WHEN c2.entry_type = 'assessment' THEN c2.amount ELSE -c2.amount END AS amt
                              FROM charges c2 JOIN terms t2 ON t2.term_id = c2.term_id WHERE c2.status = 'active' AND t2.sort_key < ?
                              UNION ALL
                              SELECT p2.student_id, -p2.amount FROM payments p2 JOIN terms t3 ON t3.term_id = p2.term_id
                              WHERE p2.status = 'posted' AND t3.sort_key < ?
                           ) x GROUP BY x.student_id) pv ON pv.student_id = s.student_id
                LEFT JOIN clearances cl ON cl.student_id = s.student_id AND cl.term_id = ?";
        $params = [$term['term_id'], $term['term_id'], $term['sort_key'], $term['sort_key'], $term['term_id']];
        return [$sql, $params];
    }

    /**
     * Filters: q, course_id, year_level, standing (with_balance | paid | cleared | not_cleared | eligible | not_assessed), status.
     * @return array{0:string,1:array}
     */
    private function accountsWhere(array $f): array
    {
        $cond = ['1=1'];
        $params = [];
        $q = trim((string) ($f['q'] ?? ''));
        if ($q !== '') {
            $like = '%' . addcslashes($q, '\\%_') . '%';
            $cond[] = "(a.student_no LIKE ? OR CONCAT(a.first_name, ' ', a.last_name) LIKE ? OR CONCAT(a.last_name, ', ', a.first_name) LIKE ? OR a.last_name LIKE ?)";
            array_push($params, $like, $like, $like, $like);
        }
        if (!empty($f['course_id'])) {
            $cond[] = 'a.course_id = ?';
            $params[] = (int) $f['course_id'];
        }
        if (!empty($f['year_level'])) {
            $cond[] = 'a.year_level = ?';
            $params[] = (int) $f['year_level'];
        }
        if (($f['status'] ?? 'active') === 'active') {
            $cond[] = "a.account_status = 'active'";
        }
        switch ($f['standing'] ?? '') {
            case 'with_balance': $cond[] = 'a.balance > 0'; break;
            case 'paid':         $cond[] = 'a.balance <= 0 AND a.assessed > 0'; break;
            case 'cleared':      $cond[] = "a.clearance_status = 'cleared'"; break;
            case 'not_cleared':  $cond[] = "(a.clearance_status IS NULL OR a.clearance_status <> 'cleared')"; break;
            case 'eligible':     $cond[] = "a.balance <= 0 AND a.assessed > 0 AND (a.clearance_status IS NULL OR a.clearance_status <> 'cleared')"; break;
            case 'not_assessed': $cond[] = 'a.assessed = 0'; break;
        }
        return [' WHERE ' . implode(' AND ', $cond), $params];
    }

    public function countAccounts(array $term, array $f): int
    {
        [$inner, $p1] = $this->accountsSql($term);
        [$where, $p2] = $this->accountsWhere($f);
        return (int) $this->scalar("SELECT COUNT(*) FROM ($inner) a $where", [...$p1, ...$p2]);
    }

    public function accounts(array $term, array $f, int $limit = 25, int $offset = 0, string $order = 'name'): array
    {
        [$inner, $p1] = $this->accountsSql($term);
        [$where, $p2] = $this->accountsWhere($f);
        $limit = max(1, $limit);
        $offset = max(0, $offset);
        $orderBy = match ($order) {
            'balance' => 'a.balance DESC, a.last_name, a.first_name',
            'course' => 'a.course_code, a.year_level, a.last_name, a.first_name',
            default => 'a.last_name, a.first_name',
        };
        return $this->fetchAll("SELECT a.* FROM ($inner) a $where ORDER BY $orderBy LIMIT $limit OFFSET $offset", [...$p1, ...$p2]);
    }

    /** Totals across the filtered accounts. */
    public function accountTotals(array $term, array $f): array
    {
        [$inner, $p1] = $this->accountsSql($term);
        [$where, $p2] = $this->accountsWhere($f);
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS students, COALESCE(SUM(a.assessed), 0) AS assessed, COALESCE(SUM(a.discount), 0) AS discount,
                    COALESCE(SUM(a.paid), 0) AS paid, COALESCE(SUM(a.previous), 0) AS previous,
                    COALESCE(SUM(CASE WHEN a.balance > 0 THEN a.balance ELSE 0 END), 0) AS receivable,
                    SUM(CASE WHEN a.balance > 0 THEN 1 ELSE 0 END) AS with_balance,
                    SUM(CASE WHEN a.clearance_status = 'cleared' THEN 1 ELSE 0 END) AS cleared
             FROM ($inner) a $where",
            [...$p1, ...$p2]
        );
        return array_map('floatval', $row ?? []);
    }
}
