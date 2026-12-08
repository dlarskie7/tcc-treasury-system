<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Course;
use App\Models\Student;
use App\Models\User;

/**
 * Admin › Students: create, edit, activate / deactivate student accounts, reset a password.
 * A student with financial records is never deleted (the records must stay) — the account is deactivated instead.
 */
final class StudentController extends Controller
{
    private Student $students;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->students = new Student();
    }

    public function index(): Response
    {
        $f = array_filter([
            'q' => $this->request->string('q'),
            'course_id' => $this->request->int('course_id'),
            'year_level' => $this->request->int('year_level'),
            'status' => $this->request->string('status'),
        ], static fn($v) => $v !== '' && $v !== 0);
        [$page, $per, $offset] = $this->paging(15);
        $total = $this->students->countFiltered($f);
        return $this->form(null, [
            'filters' => $f, 'rows' => $this->students->page($f, $per, $offset),
            'page' => $page, 'pages' => max(1, (int) ceil($total / $per)), 'total' => $total,
        ]);
    }

    public function edit(int $id): Response
    {
        $row = $this->students->findFull($id);
        if (!$row) {
            return $this->notFound('Student not found');
        }
        return $this->form($row, ['filters' => [], 'rows' => [], 'page' => 1, 'pages' => 1, 'total' => 0]);
    }

    private function form(?array $editRow, array $list): Response
    {
        return $this->view('admin/students/index', $list + [
            'editRow' => $editRow,
            'courses' => (new Course())->all('course_code'),
        ], 'Students', 'students');
    }

    /** @return array{0:?array,1:string} the cleaned fields, or an error message */
    private function validated(int $exceptId = 0): array
    {
        $d = [
            'student_no' => $this->request->string('student_no'),
            'first_name' => $this->request->string('first_name'),
            'middle_name' => $this->request->string('middle_name') ?: null,
            'last_name' => $this->request->string('last_name'),
            'course_id' => $this->request->int('course_id'),
            'year_level' => $this->request->int('year_level'),
            'contact_no' => $this->request->string('contact_no') ?: null,
            'email' => $this->request->string('email') ?: null,
        ];
        if ($d['student_no'] === '' || $d['first_name'] === '' || $d['last_name'] === '') {
            return [null, 'Student No., first name and last name are required.'];
        }
        if (!preg_match('/^[A-Za-z0-9-]{3,30}$/', $d['student_no'])) {
            return [null, 'The Student No. may only contain letters, numbers and dashes.'];
        }
        if (!(new Course())->find($d['course_id'])) {
            return [null, 'Please choose a course.'];
        }
        if ($d['year_level'] < 1 || $d['year_level'] > 6) {
            return [null, 'Please choose the year level.'];
        }
        if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return [null, 'The e-mail address is not valid.'];
        }
        if ($this->students->numberTaken($d['student_no'], $exceptId)) {
            return [null, 'That Student No. is already registered.'];
        }
        return [$d, ''];
    }

    public function store(): Response
    {
        [$d, $err] = $this->validated();
        if (!$d) {
            return $this->redirectWithInput('admin/students', $err);
        }
        $password = (string) $this->request->post('password', '');
        if (strlen($password) < 8) {
            return $this->redirectWithInput('admin/students', 'The temporary password must be at least 8 characters.');
        }
        $users = new User();
        if ($users->usernameTaken($d['student_no'])) {
            return $this->redirectWithInput('admin/students', 'That Student No. is already used as a username.');
        }
        $this->students->transaction(function () use ($d, $password, $users): void {
            $uid = $users->createAccount([
                'username' => $d['student_no'], 'role' => 'student', 'must_change_password' => 1,
                'full_name' => $d['first_name'] . ' ' . $d['last_name'], 'email' => $d['email'],
            ], $password);
            $this->students->create($d + ['user_id' => $uid]);
        });
        $this->log('create_student', 'Added student ' . $d['student_no'] . ' — ' . $d['last_name'] . ', ' . $d['first_name']);
        return $this->redirectWith('admin/students', 'Student added. They sign in with their Student No. and the temporary password, and will be asked to change it.');
    }

    public function update(int $id): Response
    {
        $row = $this->students->findFull($id);
        if (!$row) {
            return $this->notFound('Student not found');
        }
        [$d, $err] = $this->validated($id);
        if (!$d) {
            return $this->redirectWithInput("admin/students/$id/edit", $err);
        }
        $users = new User();
        if ($d['student_no'] !== $row['student_no'] && $users->usernameTaken($d['student_no'], (int) $row['user_id'])) {
            return $this->redirectWithInput("admin/students/$id/edit", 'That Student No. is already used as a username.');
        }
        $this->students->transaction(function () use ($id, $d, $row, $users): void {
            $this->students->update($id, $d);
            $users->update((int) $row['user_id'], ['username' => $d['student_no'], 'full_name' => $d['first_name'] . ' ' . $d['last_name'], 'email' => $d['email']]);
        });
        $this->log('update_student', 'Updated student ' . $d['student_no']);
        return $this->redirectWith('admin/students', 'Student updated.');
    }

    public function toggle(int $id): Response
    {
        $row = $this->students->findFull($id);
        if (!$row) {
            return $this->notFound('Student not found');
        }
        $new = (new User())->toggleStatus((int) $row['user_id']);
        $this->log('toggle_status', ($new === 'active' ? 'Activated' : 'Deactivated') . ' student ' . $row['student_no']);
        return $this->redirectWith('admin/students', 'Student account ' . ($new === 'active' ? 'activated.' : 'deactivated.'));
    }

    public function resetPassword(int $id): Response
    {
        $row = $this->students->findFull($id);
        if (!$row) {
            return $this->notFound('Student not found');
        }
        $password = (string) $this->request->post('password', '');
        if (strlen($password) < 8) {
            return $this->redirectWith('admin/students', 'The temporary password must be at least 8 characters.', 'error');
        }
        (new User())->setPassword((int) $row['user_id'], $password, true);
        $this->log('reset_password', 'Reset the password of student ' . $row['student_no']);
        return $this->redirectWith('admin/students', 'Password reset for ' . $row['student_no'] . '. They must change it at next sign-in.');
    }

    public function destroy(int $id): Response
    {
        $row = $this->students->findFull($id);
        if (!$row) {
            return $this->notFound('Student not found');
        }
        if ($this->students->hasTransactions($id)) {
            return $this->redirectWith('admin/students', 'This student has financial records, which must be kept. Deactivate the account instead.', 'error');
        }
        $this->students->transaction(function () use ($row): void {
            (new User())->delete((int) $row['user_id']);   // the profile goes with it (cascade)
        });
        $this->log('delete_student', 'Deleted student ' . $row['student_no']);
        return $this->redirectWith('admin/students', 'Student deleted.');
    }
}
