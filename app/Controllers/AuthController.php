<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;

/** Login page, login, and logout. */
final class AuthController extends Controller
{
    /** GET / — the login form (already logged-in users go straight to their dashboard). */
    public function showLogin(): Response
    {
        if ($role = $this->auth->role()) {
            return $this->redirect($role->home());
        }
        $html = View::render('auth/login', [
            'timedOut' => $this->request->query('timeout') !== null,
            'flash' => Session::takeFlash(),
        ]);
        return Response::html($html);
    }

    /** POST /login */
    public function login(): Response
    {
        $username = $this->request->string('username');
        $password = (string) $this->request->post('password', '');

        $result = $this->auth->attempt($username, $password, $this->request->ip());
        if (!$result['ok']) {
            return $this->redirectWithInput('', $result['error'], ['username' => $username]);
        }
        return $this->redirect($result['role']->home());
    }

    /** GET /logout */
    public function logout(): Response
    {
        $this->auth->logout($this->request->ip());
        return $this->redirect('');
    }
}
