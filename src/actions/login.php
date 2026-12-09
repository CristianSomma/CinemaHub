<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Exceptions\AuthenticationException;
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
$identifier = InputSanitizer::sanitize($_POST['identifier'] ?? null);
$password = InputSanitizer::sanitize($_POST['password'] ?? null, true);

try {
    $connection = require __DIR__ . '/../config/database.php';
    $authService = new AuthService(new UserRepository($connection));
    $user = $authService->login($identifier, $password);
    SessionManager::setFlashMessage('success', 'Welcome back, ' . $user->getUsername() . '!');
    header('Location: /account.php');
    exit;
} catch (\InvalidArgumentException | AuthenticationException $exception) {
    SessionManager::setFlashMessage('error', $exception->getMessage());
    header('Location: /login.php');
    exit;
} catch (\Throwable $exception) {
    error_log('Errore durante il login: ' . $exception->getMessage());
    SessionManager::setFlashMessage('error', 'Si è verificato un errore durante l’accesso.');
    header('Location: /login.php');
    exit;
}
