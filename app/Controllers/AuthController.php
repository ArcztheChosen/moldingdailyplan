<?php

declare(strict_types=1);

final class AuthController
{
    public static function showLogin(): void
    {
        if (Auth::check()) {
            redirect(self::home());
        }
        self::renderLogin();
    }

    public static function login(): void
    {
        if (Auth::check()) {
            redirect(self::home());
        }

        $employeeId = trim((string) ($_POST['employee_id'] ?? ''));

        if (!Auth::verifyCsrf($_POST['_token'] ?? null)) {
            self::renderLogin('Your session expired. Please try again.', 400);
            return;
        }
        if ($employeeId === '' || strlen($employeeId) > 30) {
            self::renderLogin('Enter or scan your Employee ID.', 422);
            return;
        }

        $user = User::findActiveByEmployeeId($employeeId);
        if ($user === null) {
            self::renderLogin('Employee ID not found or inactive.', 401);
            return;
        }

        Auth::login($user);
        redirect(self::home());
    }

    public static function logout(): void
    {
        if (Auth::verifyCsrf($_POST['_token'] ?? null)) {
            Auth::logout();
        }
        redirect('');
    }

    /** Where a logged-in user lands: scanner users go straight to the scanner, or to the Dashboard while it is off. */
    private static function home(): string
    {
        return Auth::user()['role'] === 'scanner' && AppSettings::on('scanner_on') ? 'scanner' : 'dashboard';
    }

    private static function renderLogin(?string $error = null, int $status = 200): void
    {
        http_response_code($status);
        $app = require __DIR__ . '/../Config/app.php';
        render('pages/login', [
            'title'        => 'Login | ' . $app['name'],
            'description'  => 'Log in to ' . $app['name'] . ' with your Employee ID.',
            'script'       => 'login',
            'alertType'    => $error === null ? '' : 'error',
            'alertMessage' => $error ?? '',
        ]);
    }
}
