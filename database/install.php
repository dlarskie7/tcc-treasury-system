<?php
declare(strict_types=1);

/**
 * Creates the database, the tables (database/schema.sql) and demo data.
 *
 *   php database/install.php            create everything (keeps existing data if the database exists)
 *   php database/install.php --fresh    drop the database first and start over
 *   php database/install.php --no-demo  accounts and settings only, no sample students / payments
 *
 * Demo logins are printed at the end.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('APP_ROOT', dirname(__DIR__));
require APP_ROOT . '/config/env.php';

$fresh = in_array('--fresh', $argv, true);
$demo = !in_array('--no-demo', $argv, true);

$pdo = new PDO('mysql:host=' . DB_HOST . ';charset=utf8mb4', DB_USER, DB_PASS, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
if ($fresh) {
    $pdo->exec('DROP DATABASE IF EXISTS `' . DB_NAME . '`');
}
$pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
$pdo->exec('USE `' . DB_NAME . '`');
$pdo->exec("SET time_zone = '+08:00'");

// ---- schema ---------------------------------------------------------------------------------
$sql = (string) file_get_contents(APP_ROOT . '/database/schema.sql');
foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $statement) {
    $clean = trim(preg_replace('/^\s*--.*$/m', '', $statement));
    if ($clean !== '') {
        $pdo->exec($clean);
    }
}
echo "Schema ready.\n";

if ((int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0) {
    echo "Users already exist - demo data skipped. Use --fresh to start over.\n";
    exit(0);
}

// ---- helpers ----------------------------------------------------------------------------------
$hash = static fn(string $p): string => password_hash($p, PASSWORD_DEFAULT);
$insert = static function (string $table, array $row) use ($pdo): int {
    $cols = implode(',', array_keys($row));
    $marks = implode(',', array_fill(0, count($row), '?'));
    $pdo->prepare("INSERT INTO $table ($cols) VALUES ($marks)")->execute(array_values($row));
    return (int) $pdo->lastInsertId();
};

$ADMIN_PW = 'admin123';
$TREASURY_PW = 'treasury123';
$STUDENT_PW = 'student123';

// ---- staff ----------------------------------------------------------------------------------
$adminId = $insert('users', ['username' => 'admin', 'password_hash' => $hash($ADMIN_PW), 'role' => 'admin', 'full_name' => 'System Administrator', 'position' => 'Administrator', 'email' => 'admin@tcc.edu.ph']);
$headId = $insert('users', ['username' => 'treasury', 'password_hash' => $hash($TREASURY_PW), 'role' => 'treasury', 'full_name' => 'Arnel Zafra', 'position' => 'Treasury Head', 'email' => 'treasury@tcc.edu.ph']);
$cashierId = $insert('users', ['username' => 'cashier', 'password_hash' => $hash($TREASURY_PW), 'role' => 'treasury', 'full_name' => 'Maria Santos', 'position' => 'Cashier', 'email' => 'cashier@tcc.edu.ph']);

if (!$demo) {
    echo "Created accounts only (--no-demo).\n";
    exit(0);
}

// ---- courses, terms, fees ----------------------------------------------------------------------------
$courses = [];
foreach ([['BSIT', 'Bachelor of Science in Information Technology'], ['BIT', 'Bachelor in Industrial Technology'], ['BSED', 'Bachelor of Secondary Education'], ['BEED', 'Bachelor of Elementary Education'], ['BSBA', 'Bachelor of Science in Business Administration'], ['BSCRIM', 'Bachelor of Science in Criminology']] as [$code, $name]) {
    $courses[$code] = $insert('courses', ['course_code' => $code, 'course_name' => $name]);
}

$terms = [];
foreach ([['2025-2026', '1st Semester'], ['2025-2026', '2nd Semester'], ['2026-2027', '1st Semester']] as [$sy, $sem]) {
    $key = (int) substr($sy, 0, 4) * 10 + (array_search($sem, ['1st Semester', '2nd Semester', 'Summer'], true) + 1);
    $terms[] = $insert('terms', ['school_year' => $sy, 'semester' => $sem, 'sort_key' => $key, 'is_current' => $sy === '2026-2027' ? 1 : 0]);
}
[$t1, $t2, $t3] = $terms;

$fees = [];
foreach ([
    ['TUI', 'Tuition Fee', 'Tuition', 3500.00], ['REG', 'Registration Fee', 'Miscellaneous', 200.00], ['LIB', 'Library Fee', 'Miscellaneous', 300.00],
    ['MED', 'Medical & Dental Fee', 'Miscellaneous', 250.00], ['ATH', 'Athletic Fee', 'Miscellaneous', 200.00], ['SSG', 'Student Council Fee', 'Miscellaneous', 150.00],
    ['ID', 'School ID', 'Miscellaneous', 120.00], ['LAB', 'Laboratory Fee', 'Laboratory', 800.00], ['COM', 'Computer Laboratory Fee', 'Laboratory', 1000.00], ['OTH', 'Certification Fee', 'Other', 50.00],
] as [$code, $name, $cat, $amt]) {
    $fees[$code] = $insert('fee_types', ['fee_code' => $code, 'fee_name' => $name, 'category' => $cat, 'default_amount' => $amt]);
}
$feeAmount = [];
foreach ($pdo->query('SELECT fee_id, default_amount FROM fee_types') as $r) {
    $feeAmount[(int) $r['fee_id']] = (float) $r['default_amount'];
}
$feeName = [];
foreach ($pdo->query('SELECT fee_id, fee_name FROM fee_types') as $r) {
    $feeName[(int) $r['fee_id']] = $r['fee_name'];
}

// ---- students --------------------------------------------------------------------------------
mt_srand(2026);
$first = ['Juan', 'Maria', 'Jose', 'Ana', 'Mark', 'Angel', 'John', 'Grace', 'Paolo', 'Rica', 'Carlo', 'Jasmine', 'Kevin', 'Hannah', 'Ryan', 'Bea', 'Joshua', 'Camille', 'Miguel', 'Trisha', 'Daniel', 'Nicole', 'Francis', 'Jessa', 'Leo', 'Mika', 'Neil', 'Shaira', 'Vince', 'Lyka'];
$last = ['Dela Cruz', 'Santos', 'Reyes', 'Garcia', 'Mendoza', 'Bautista', 'Villanueva', 'Ramos', 'Aquino', 'Castillo', 'Navarro', 'Flores', 'Cabrera', 'Domingo', 'Lopez', 'Tan', 'Gonzales', 'Rivera', 'Pascual', 'Torres', 'Abella', 'Alcantara', 'Pacaña', 'Cañete', 'Enriquez', 'Ouano', 'Lumapas', 'Yap', 'Sy', 'Uy'];
$middle = ['Perez', 'Lim', 'Cruz', 'Diaz', 'Go', 'Ong', 'Salazar', 'Tiu'];
$courseCodes = array_keys($courses);

$settingsRow = static fn(string $k) => (int) $pdo->query("SELECT setting_value FROM settings WHERE setting_key = '$k'")->fetchColumn();
$orSeq = 1;
$clSeq = 1;
$students = [];

for ($i = 0; $i < 30; $i++) {
    $code = $courseCodes[$i % count($courseCodes)];
    $year = 1 + ($i % 4);
    $no = sprintf('%d-%05d', 2026 - $year, 101 + $i);
    $uid = $insert('users', ['username' => $no, 'password_hash' => $hash($STUDENT_PW), 'role' => 'student', 'full_name' => $first[$i] . ' ' . $last[$i], 'email' => strtolower(str_replace(' ', '', $first[$i] . '.' . $last[$i])) . '@student.tcc.edu.ph']);
    $sid = $insert('students', [
        'user_id' => $uid, 'student_no' => $no, 'first_name' => $first[$i], 'middle_name' => $middle[$i % count($middle)], 'last_name' => $last[$i],
        'course_id' => $courses[$code], 'year_level' => $year, 'contact_no' => '09' . mt_rand(100000000, 999999999),
        'email' => strtolower(str_replace(' ', '', $first[$i] . '.' . $last[$i])) . '@student.tcc.edu.ph',
    ]);
    $students[] = ['id' => $sid, 'uid' => $uid, 'code' => $code, 'year' => $year, 'i' => $i];
}

$charge = static function (int $sid, int $term, ?int $feeId, string $type, string $desc, float $amt, string $when) use ($insert, $headId): void {
    $insert('charges', ['student_id' => $sid, 'term_id' => $term, 'fee_id' => $feeId, 'entry_type' => $type, 'description' => $desc, 'amount' => $amt, 'created_by' => $headId, 'created_at' => $when]);
};
$pay = static function (int $sid, int $term, ?int $feeId, float $amt, string $method, string $when, int $cashier) use ($insert, &$orSeq): void {
    $year = substr($when, 0, 4);
    $insert('payments', [
        'or_number' => sprintf('OR%s-%06d', $year, $orSeq++), 'student_id' => $sid, 'term_id' => $term, 'fee_id' => $feeId, 'amount' => $amt, 'payment_method' => $method,
        'reference_no' => $method === 'Cash' ? null : (string) mt_rand(1000000000, 9999999999), 'received_by' => $cashier, 'paid_at' => $when,
    ]);
};

$methods = ['Cash', 'Cash', 'Cash', 'GCash', 'GCash', 'Bank Transfer'];
$termDates = [[$t1, '2025-08-', 'closed'], [$t2, '2026-01-', 'closed'], [$t3, '2026-08-', 'open']];

foreach ($students as $st) {
    $sid = $st['id'];
    $feeSet = ['TUI', 'REG', 'LIB', 'MED', 'ATH', 'SSG'];
    $feeSet[] = in_array($st['code'], ['BSIT', 'BIT'], true) ? 'COM' : 'LAB';
    if ($st['year'] === 1) {
        $feeSet[] = 'ID';
    }

    foreach ($termDates as $ti => [$term, $prefix, $state]) {
        // new students (year 1) have no records before the current term
        if ($st['year'] === 1 && $state === 'closed') {
            continue;
        }
        $base = $prefix . sprintf('%02d', 5 + $ti) . ' 09:00:00';
        $total = 0.0;
        $mult = $st['year'] >= 3 ? 1.15 : 1.0;
        foreach ($feeSet as $fc) {
            $amt = $fc === 'TUI' ? round($feeAmount[$fees[$fc]] * $mult, 2) : $feeAmount[$fees[$fc]];
            $charge($sid, $term, $fees[$fc], 'assessment', $feeName[$fees[$fc]], $amt, $base);
            $total += $amt;
        }
        // scholars
        if ($st['i'] % 5 === 0) {
            $disc = round($total * 0.5, 2);
            $charge($sid, $term, null, 'discount', 'Academic Scholarship (50%)', $disc, $base);
            $total -= $disc;
        }

        $day = 8 + ($st['i'] % 18);
        $when = $prefix . sprintf('%02d', min(28, 7 + $ti)) . sprintf(' %02d:%02d:00', 8 + ($st['i'] % 8), ($st['i'] * 7) % 60);
        $when = substr($prefix, 0, 8) . sprintf('%02d', $day) . substr($when, 10);

        if ($state === 'closed') {
            // previous terms: mostly settled; a few students still owe something
            $cashier = $st['i'] % 2 ? $cashierId : $headId;
            if ($st['i'] % 7 === 3) {
                $pay($sid, $term, null, round($total * 0.8, 2), $methods[$st['i'] % 6], $when, $cashier);   // leaves an unpaid balance
            } else {
                $half = round($total / 2, 2);
                $pay($sid, $term, $fees['TUI'], $half, $methods[$st['i'] % 6], $when, $cashier);
                $pay($sid, $term, null, round($total - $half, 2), 'Cash', date('Y-m-d H:i:s', strtotime($when) + 86400 * 20), $cashier);
                if ($ti === 1 || $st['i'] % 3 === 0) {
                    $insert('clearances', [
                        'control_no' => sprintf('CL%s-%05d', substr($termDates[$ti][1], 0, 4), $clSeq++), 'student_id' => $sid, 'term_id' => $term,
                        'status' => 'cleared', 'cleared_by' => $headId, 'cleared_at' => date('Y-m-d H:i:s', strtotime($when) + 86400 * 21),
                    ]);
                }
            }
        } else {
            // current term: a mix of fully paid, part paid and nothing paid yet
            $cashier = $st['i'] % 2 ? $cashierId : $headId;
            $recent = date('Y-m-d H:i:s', strtotime('-' . (($st['i'] * 3) % 12) . ' days 09:30'));
            $behavior = $st['i'] % 6;
            $carry = ($st['i'] % 7 === 3 && $st['year'] > 1) ? round(($total * 0.2), 2) : 0.0;   // carried over from last term (computed by the ledger)
            if ($behavior === 0) {                       // fully paid (including carried balance)
                $pay($sid, $term, null, round($total + $carry * 1.0, 2), $methods[$st['i'] % 6], $recent, $cashier);
            } elseif ($behavior === 1 || $behavior === 2) {   // part paid
                $pay($sid, $term, $fees['TUI'], round($total * 0.4, 2), $methods[$st['i'] % 6], $recent, $cashier);
                if ($behavior === 2) {
                    $pay($sid, $term, null, round($total * 0.2, 2), 'GCash', date('Y-m-d H:i:s', strtotime($recent) + 86400 * 2), $cashierId);
                }
            } elseif ($behavior === 3) {                 // paid in full, tuition then the rest
                $pay($sid, $term, $fees['TUI'], round($total * 0.6, 2), 'Cash', $recent, $cashier);
                $pay($sid, $term, null, round($total * 0.4 + $carry, 2), 'Cash', date('Y-m-d H:i:s', strtotime($recent) + 3600), $cashier);
            }
            // behaviours 4 and 5: nothing paid yet
        }
    }
}

// a voided receipt, announcements, notifications
$firstPay = (int) $pdo->query("SELECT payment_id FROM payments ORDER BY payment_id DESC LIMIT 1")->fetchColumn();
$pdo->prepare("UPDATE payments SET status = 'void', void_reason = 'Wrong amount encoded', voided_by = ?, voided_at = NOW() WHERE payment_id = ?")->execute([$headId, $firstPay]);

$insert('announcements', ['title' => 'Deadline of payment - 1st Semester 2026-2027', 'body' => "All students are reminded to settle their balances at the Treasury Office on or before the last day of the prelim examination to avoid any hold on clearance.\n\nYou may now view your balance online.", 'audience' => 'students', 'posted_by' => $headId]);
$insert('announcements', ['title' => 'Cashier hours', 'body' => 'The Treasury Office receives payments Monday to Friday, 8:00 AM to 4:00 PM (no noon break during enrollment week).', 'audience' => 'all', 'posted_by' => $adminId]);

foreach ($pdo->query("SELECT user_id FROM users WHERE role = 'student' LIMIT 30") as $u) {
    $insert('notifications', ['user_id' => $u['user_id'], 'title' => 'Welcome to the Treasury System', 'body' => 'You can now view your balance, payments and clearance online.', 'link' => 'student/dashboard']);
}

// advance the number series past the demo data
$pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'or_next'")->execute([(string) $orSeq]);
$pdo->prepare("UPDATE settings SET setting_value = ? WHERE setting_key = 'clearance_next'")->execute([(string) $clSeq]);

echo "Demo data created: 30 students, 3 terms, " . ($orSeq - 1) . " receipts.\n\n";
echo "Demo logins (change them before real use):\n";
echo "  Admin     admin       / $ADMIN_PW\n";
echo "  Treasury  treasury    / $TREASURY_PW   (also: cashier / $TREASURY_PW)\n";
echo "  Student   2025-00101 ... / $STUDENT_PW  (the Student No. is the username)\n";
