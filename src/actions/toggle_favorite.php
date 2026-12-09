<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Models\Favorite;
use CinemaHub\Repositories\FavoriteRepository;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Support\SessionManager;

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metodo non consentito.');
}
verify_csrf_token();
$movieId = filter_var($_POST['movie_id'] ?? null, FILTER_VALIDATE_INT);
$returnTo = safe_return_path($_POST['return_to'] ?? null, '/discover.php');
if (!$movieId || $movieId < 1) {
    SessionManager::setFlashMessage('error', 'Film non valido.');
    header('Location: ' . $returnTo);
    exit;
}

try {
    $connection = DatabaseConnection::create();
    if ((new MovieRepository($connection))->findById((int) $movieId) === null) {
        throw new \InvalidArgumentException('Il film selezionato non esiste.');
    }
    $repository = new FavoriteRepository($connection);
    $userId = (int) SessionManager::getUserId();

    if ($repository->exists($userId, (int) $movieId)) {
        $repository->delete($userId, (int) $movieId);
        SessionManager::setFlashMessage('success', 'Film removed from your favorites.');
    } else {
        $repository->create(new Favorite($userId, (int) $movieId));
        SessionManager::setFlashMessage('success', 'Film added to your favorites.');
    }
} catch (\Throwable $exception) {
    error_log('Errore durante l’aggiornamento dei preferiti: ' . $exception->getMessage());
    SessionManager::setFlashMessage('error', 'Impossibile aggiornare i preferiti.');
}
header('Location: ' . $returnTo);
exit;
