<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Student;
use App\Models\User;

/** "My Account" for every role: who you are, and change your own password. Never takes a user id from the request. */
final class AccountController extends Controller
{
    public function index(): Response
    {
        $user = $this->auth->user();
        return $this->view('account/index', [
            'account' => $user,
            'student' => $user['role'] === 'student' ? (new Student())->findByUser($this->auth->id()) : null,
        ], 'My Account', 'account');
    }

    public function changePassword(): Response
    {
        $users = new User();
        $user = $users->find($this->auth->id());
        $current = (string) $this->request->post('current_password', '');
        $new = (string) $this->request->post('new_password', '');
        $confirm = (string) $this->request->post('confirm_password', '');

        if (!$user || !password_verify($current, $user['password_hash'])) {
            return $this->redirectWith('account', 'Your current password is not correct.', 'error');
        }
        if (strlen($new) < 8) {
            return $this->redirectWith('account', 'The new password must be at least 8 characters.', 'error');
        }
        if ($new !== $confirm) {
            return $this->redirectWith('account', 'The new password and its confirmation do not match.', 'error');
        }
        if (hash_equals($current, $new)) {
            return $this->redirectWith('account', 'Please choose a password different from the current one.', 'error');
        }

        $users->setPassword($this->auth->id(), $new);
        $this->log('change_password', 'Changed own password');
        return $this->redirectWith('account', 'Your password was changed.');
    }
}
