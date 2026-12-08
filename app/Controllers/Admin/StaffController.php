<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\User;

/** Admin › Treasury & Admin Staff: create accounts for treasury personnel (and other administrators). */
final class StaffController extends Controller
{
    private User $users;

    public function __construct(\App\Core\Request $request, \App\Core\Auth $auth)
    {
        parent::__construct($request, $auth);
        $this->users = new User();
    }

    public function index(): Response
    {
        return $this->page(null);
    }

    public function edit(int $id): Response
    {
        $row = $this->users->findStaff($id);
        return $row ? $this->page($row) : $this->notFound('Staff account not found');
    }

    private function page(?array $editRow): Response
    {
        return $this->view('admin/staff/index', ['editRow' => $editRow, 'staff' => $this->users->staff(), 'me' => $this->auth->id()], 'Treasury & Admin Staff', 'staff');
    }

    /** @return array{0:?array,1:string} */
    private function validated(int $exceptId = 0): array
    {
        $d = [
            'username' => $this->request->string('username'),
            'full_name' => $this->request->string('full_name'),
            'position' => $this->request->string('position') ?: null,
            'email' => $this->request->string('email') ?: null,
            'role' => $this->request->string('role') === 'admin' ? 'admin' : 'treasury',
        ];
        if ($d['username'] === '' || $d['full_name'] === '') {
            return [null, 'Username and full name are required.'];
        }
        if (!preg_match('/^[A-Za-z0-9._-]{3,40}$/', $d['username'])) {
            return [null, 'The username may only contain letters, numbers, dots, dashes and underscores (3–40 characters).'];
        }
        if ($d['email'] !== null && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            return [null, 'The e-mail address is not valid.'];
        }
        if ($this->users->usernameTaken($d['username'], $exceptId)) {
            return [null, 'That username is already taken.'];
        }
        return [$d, ''];
    }

    public function store(): Response
    {
        [$d, $err] = $this->validated();
        if (!$d) {
            return $this->redirectWithInput('admin/staff', $err);
        }
        $password = (string) $this->request->post('password', '');
        if (strlen($password) < 8) {
            return $this->redirectWithInput('admin/staff', 'The temporary password must be at least 8 characters.');
        }
        $d['must_change_password'] = 1;
        $this->users->createAccount($d, $password);
        $this->log('create_staff', 'Added ' . $d['role'] . ' account ' . $d['username']);
        return $this->redirectWith('admin/staff', 'Account created. They will be asked to change the temporary password at first sign-in.');
    }

    public function update(int $id): Response
    {
        $row = $this->users->findStaff($id);
        if (!$row) {
            return $this->notFound('Staff account not found');
        }
        [$d, $err] = $this->validated($id);
        if (!$d) {
            return $this->redirectWithInput("admin/staff/$id/edit", $err);
        }
        if ($id === $this->auth->id() && $d['role'] !== $row['role']) {
            return $this->redirectWithInput("admin/staff/$id/edit", 'You cannot change your own role.');
        }
        $this->users->update($id, $d);
        $this->log('update_staff', 'Updated account ' . $d['username']);
        return $this->redirectWith('admin/staff', 'Account updated.');
    }

    public function toggle(int $id): Response
    {
        $row = $this->users->findStaff($id);
        if (!$row) {
            return $this->notFound('Staff account not found');
        }
        if ($id === $this->auth->id()) {
            return $this->redirectWith('admin/staff', 'You cannot deactivate your own account.', 'error');
        }
        $new = $this->users->toggleStatus($id);
        $this->log('toggle_status', ($new === 'active' ? 'Activated ' : 'Deactivated ') . $row['username']);
        return $this->redirectWith('admin/staff', 'Account ' . ($new === 'active' ? 'activated.' : 'deactivated.'));
    }

    public function resetPassword(int $id): Response
    {
        $row = $this->users->findStaff($id);
        if (!$row) {
            return $this->notFound('Staff account not found');
        }
        $password = (string) $this->request->post('password', '');
        if (strlen($password) < 8) {
            return $this->redirectWith('admin/staff', 'The temporary password must be at least 8 characters.', 'error');
        }
        $this->users->setPassword($id, $password, $id !== $this->auth->id());
        $this->log('reset_password', 'Reset the password of ' . $row['username']);
        return $this->redirectWith('admin/staff', 'Password reset for ' . $row['username'] . '.');
    }

    public function destroy(int $id): Response
    {
        $row = $this->users->findStaff($id);
        if (!$row) {
            return $this->notFound('Staff account not found');
        }
        if ($id === $this->auth->id()) {
            return $this->redirectWith('admin/staff', 'You cannot delete your own account.', 'error');
        }
        if ($this->users->hasHistory($id)) {
            return $this->redirectWith('admin/staff', 'This account has recorded transactions or activity, which must be kept. Deactivate it instead.', 'error');
        }
        $this->users->transaction(function () use ($id): void {
            $this->users->delete($id);
        });
        $this->log('delete_staff', 'Deleted account ' . $row['username']);
        return $this->redirectWith('admin/staff', 'Account deleted.');
    }
}
