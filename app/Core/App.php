<?php
declare(strict_types=1);

namespace App\Core;

/**
 * The application kernel: starts the session, enforces the inactivity timeout,
 * loads the route files, runs the matching controller and sends the response.
 */
final class App
{
    public function run(): void
    {
        Session::start();
        $request = new Request();
        Url::setBase($request->basePath());
        $auth = new Auth();

        try {
            if ($auth->enforceTimeout()) {
                Response::redirect(url('') . '?timeout=1')->send();
                return;
            }

            $router = new Router($auth);
            foreach (glob(APP_ROOT . '/routes/*.php') ?: [] as $file) {
                (require $file)($router);
            }

            $router->dispatch($request)->send();
        } catch (\Throwable $e) {
            error_log(sprintf('Unhandled %s: %s in %s:%d', get_class($e), $e->getMessage(), $e->getFile(), $e->getLine()));
            $html = View::render('layouts/plain', [
                'pageTitle' => 'Error',
                'content' => View::render('errors/error', ['status' => 500, 'message' => 'Something went wrong. Please try again later.']),
            ]);
            Response::html($html, 500)->send();
        }
    }
}
