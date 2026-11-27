<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller;

use PDO;
use PDOException;

final class AuthController
{
    public function __construct(
        private readonly PDO $connection
    ) {
    }

    public function showRegister(): void
    {
        $this->redirectAuthenticatedUser();

        $errors = [];
        $username = '';
        $email = '';
        $csrfToken = $this->getCsrfToken();

        require dirname(__DIR__, 2) . '/Views/auth/register.php';
    }

    public function register(): void
    {
        $this->redirectAuthenticatedUser();
        $this->validateCsrfToken();

        $username = trim((string) ($_POST['username'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $passwordConfirmation = (string) ($_POST['password_confirmation'] ?? '');

        $errors = [];

        if (
            !preg_match('/^[a-zA-Z0-9_]{3,50}$/', $username)
        ) {
            $errors[] = 'Имя пользователя должно содержать от 3 до 50 латинских букв, цифр или символов подчёркивания.';
        }

        if (
            strlen($email) > 255
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false
        ) {
            $errors[] = 'Введите корректный email длиной не более 255 символов.';
        }

        if (strlen($password) < 8 || strlen($password) > 72) {
            $errors[] = 'Пароль должен содержать от 8 до 72 байт.';
        }

        if ($password !== $passwordConfirmation) {
            $errors[] = 'Пароли не совпадают.';
        }

        if ($errors !== []) {
            http_response_code(422);

            $csrfToken = $this->getCsrfToken();

            require dirname(__DIR__, 2) . '/Views/auth/register.php';

            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);

        if ($passwordHash === false) {
            http_response_code(500);
            echo 'Не удалось зарегистрировать пользователя.';

            return;
        }

        try {
            $statement = $this->connection->prepare(
                'INSERT INTO users (username, email, password_hash)
                 VALUES (:username, :email, :password_hash)'
            );

            $statement->execute([
                'username' => $username,
                'email' => $email,
                'password_hash' => $passwordHash,
            ]);
        } catch (PDOException $exception) {
            if (($exception->errorInfo[1] ?? null) === 1062) {
                $errors[] = 'Пользователь с таким именем или email уже существует.';

                http_response_code(422);

                $csrfToken = $this->getCsrfToken();

                require dirname(__DIR__, 2) . '/Views/auth/register.php';

                return;
            }

            throw $exception;
        }

        $_SESSION['flash'] = 'Регистрация завершена. Теперь войдите в аккаунт.';

        $this->redirect('/login');
    }

    public function showLogin(): void
    {
        $this->redirectAuthenticatedUser();

        $errors = [];
        $email = '';
        $csrfToken = $this->getCsrfToken();

        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);

        require dirname(__DIR__, 2) . '/Views/auth/login.php';
    }

    public function login(): void
    {
        $this->redirectAuthenticatedUser();
        $this->validateCsrfToken();

        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $statement = $this->connection->prepare(
            'SELECT id, username, password_hash, role
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $statement->execute([
            'email' => $email,
        ]);

        $user = $statement->fetch();

        if (
            $user === false
            || !password_verify($password, $user['password_hash'])
        ) {
            http_response_code(422);

            $errors = ['Неверный email или пароль.'];
            $csrfToken = $this->getCsrfToken();
            $flash = null;

            require dirname(__DIR__, 2) . '/Views/auth/login.php';

            return;
        }

        session_regenerate_id(true);

        $_SESSION['user_id'] = (int) $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

        $this->redirect('/');
    }

    public function logout(): void
    {
        $this->validateCsrfToken();

        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $parameters = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                [
                    'expires' => time() - 3600,
                    'path' => $parameters['path'],
                    'domain' => $parameters['domain'],
                    'secure' => $parameters['secure'],
                    'httponly' => $parameters['httponly'],
                    'samesite' => $parameters['samesite'] ?: 'Lax',
                ]
            );
        }

        session_destroy();

        $this->redirect('/login');
    }

    private function getCsrfToken(): string
    {
        if (!isset($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['csrf_token'];
    }

    private function validateCsrfToken(): void
    {
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $submittedToken = $_POST['csrf_token'] ?? '';

        if (
            !is_string($sessionToken)
            || !is_string($submittedToken)
            || $sessionToken === ''
            || !hash_equals($sessionToken, $submittedToken)
        ) {
            http_response_code(403);
            echo 'Недействительный токен формы. Обновите страницу и повторите попытку.';

            exit;
        }
    }

    private function redirectAuthenticatedUser(): void
    {
        if (isset($_SESSION['user_id'])) {
            $this->redirect('/');
        }
    }

    private function redirect(string $path): never
    {
        header('Location: ' . $path, true, 303);

        exit;
    }
}