<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\ReviewRepository;
use CinemaHub\Support\SessionManager;

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metodo non consentito.');
}
verify_csrf_token();
$reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);
if (!$reviewId || $reviewId < 1) {
    SessionManager::setFlashMessage('error', 'Recensione non valida.');
    header('Location: /reviews.php');
    exit;
}

try {
    $repository = new ReviewRepository(DatabaseConnection::create());
    if (!$repository->deleteOwned((int) $reviewId, (int) SessionManager::getUserId())) {
        throw new \InvalidArgumentException('La recensione non esiste o non appartiene al tuo account.');
    }
    SessionManager::setFlashMessage('success', 'Review deleted successfully.');
} catch (\InvalidArgumentException $exception) {
    SessionManager::setFlashMessage('error', $exception->getMessage());
} catch (\Throwable $exception) {
    error_log('Errore durante l’eliminazione della recensione: ' . $exception->getMessage());
    SessionManager::setFlashMessage('error', 'Impossibile eliminare la recensione.');
}
header('Location: /reviews.php');
exit;
