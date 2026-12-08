<?php
declare(strict_types=1);

namespace App\Models;

/** Read-only aggregate queries for dashboards and financial reports. */
final class Report extends Model
{
    /** Posted collections per day for the last $days days (Y-m-d => total), oldest first, zeros filled in. */
    public function dailyCollections(int $days = 14, ?int $cashier = null): array
    {
        $params = [$days - 1];
        $extra = '';
        if ($cashier) {
            $extra = ' AND received_by = ?';
            $params[] = $cashier;
        }
        $rows = $this->fetchAll(
            "SELECT DATE(paid_at) AS d, SUM(amount) AS total FROM payments
             WHERE status = 'posted' AND paid_at >= DATE_SUB(CURDATE(), INTERVAL ? DAY)$extra GROUP BY DATE(paid_at)",
            $params
        );
        $map = array_column($rows, 'total', 'd');
        $out = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-$i day"));
            $out[$d] = round((float) ($map[$d] ?? 0), 2);
        }
        return $out;
    }

    /** Collections grouped by fee category (General = no fee chosen) between two dates. */
    public function byCategory(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT COALESCE(f.category, 'General') AS label, COUNT(*) AS cnt, SUM(p.amount) AS total
             FROM payments p LEFT JOIN fee_types f ON f.fee_id = p.fee_id
             WHERE p.status = 'posted' AND p.paid_at BETWEEN ? AND ?
             GROUP BY COALESCE(f.category, 'General') ORDER BY total DESC",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    public function byFee(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT COALESCE(f.fee_name, 'General / Balance payment') AS label, COUNT(*) AS cnt, SUM(p.amount) AS total
             FROM payments p LEFT JOIN fee_types f ON f.fee_id = p.fee_id
             WHERE p.status = 'posted' AND p.paid_at BETWEEN ? AND ?
             GROUP BY COALESCE(f.fee_name, 'General / Balance payment') ORDER BY total DESC",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    public function byMethod(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT payment_method AS label, COUNT(*) AS cnt, SUM(amount) AS total FROM payments
             WHERE status = 'posted' AND paid_at BETWEEN ? AND ? GROUP BY payment_method ORDER BY total DESC",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    public function byCashier(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT u.full_name AS label, COUNT(*) AS cnt, SUM(p.amount) AS total FROM payments p JOIN users u ON u.user_id = p.received_by
             WHERE p.status = 'posted' AND p.paid_at BETWEEN ? AND ? GROUP BY u.user_id, u.full_name ORDER BY total DESC",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    public function byCourse(string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT c.course_code AS label, COUNT(*) AS cnt, SUM(p.amount) AS total
             FROM payments p JOIN students s ON s.student_id = p.student_id JOIN courses c ON c.course_id = s.course_id
             WHERE p.status = 'posted' AND p.paid_at BETWEEN ? AND ? GROUP BY c.course_code ORDER BY total DESC",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
    }

    public function voidedBetween(string $from, string $to): array
    {
        $row = $this->fetchOne(
            "SELECT COUNT(*) AS cnt, COALESCE(SUM(amount), 0) AS total FROM payments WHERE status = 'void' AND paid_at BETWEEN ? AND ?",
            [$from . ' 00:00:00', $to . ' 23:59:59']
        );
        return ['count' => (int) $row['cnt'], 'total' => (float) $row['total']];
    }
}
