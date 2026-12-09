<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Repositories\UserRepository;
use CinemaHub\Services\AuthService;
use CinemaHub\Support\InputSanitizer;
use CinemaHub\Support\SessionManager;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metodo non consentito.');
}

verify_csrf_token();
$username = InputSanitizer::sanitize($_POST['username'] ?? null);
$email = InputSanitizer::sanitize($_POST['email'] ?? null);
$password = InputSanitizer::sanitize($_POST['password'] ?? null, true);
$firstName = InputSanitizer::nullableString($_POST['first_name'] ?? null);
$lastName = InputSanitizer::nullableString($_POST['last_name'] ?? null);
$role = InputSanitizer::sanitize($_POST['role'] ?? null);

try {
    $connection = require __DIR__ . '/../config/database.php';
    $authService = new AuthService(new UserRepository($connection));
    $authService->register($username, $email, $password, $firstName, $lastName, $role);
    SessionManager::setFlashMessage('success', 'Account created successfully. You can now sign in.');
    header('Location: /login.php');
    exit;
} catch (\InvalidArgumentException $exception) {
    SessionManager::setFlashMessage('error', $exception->getMessage());
    header('Location: /register.php');
    exit;
} catch (\mysqli_sql_exception $exception) {
    error_log('Errore SQL durante la registrazione: ' . $exception->getMessage());
    $message = (int) $exception->getCode() === 1062
        ? 'Username or email already in use.'
        : 'Si è verificato un errore durante la creazione dell’account.';
    SessionManager::setFlashMessage('error', $message);
    header('Location: /register.php');
    exit;
} catch (\Throwable $exception) {
    error_log('Errore durante la registrazione: ' . $exception->getMessage());
    SessionManager::setFlashMessage('error', 'Si è verificato un errore durante la registrazione.');
    header('Location: /register.php');
    exit;
}
