<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Services\PosterUploader;
use CinemaHub\Support\SessionManager;

require_admin();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metodo non consentito.');
}
verify_csrf_token();
$movieId = filter_var($_POST['movie_id'] ?? null, FILTER_VALIDATE_INT);
if (!$movieId || $movieId < 1) {
    SessionManager::setFlashMessage('error', 'Film non valido.');
    header('Location: /manage-movies.php');
    exit;
}

try {
    $repository = new MovieRepository(DatabaseConnection::create());
    $movie = $repository->findById((int) $movieId);
    if ($movie === null || !$repository->delete((int) $movieId)) {
        throw new \InvalidArgumentException('Il film non esiste o non può essere eliminato.');
    }
    (new PosterUploader())->delete($movie->getPosterPath());
    SessionManager::setFlashMessage('success', 'Film eliminato. Le recensioni e i preferiti collegati sono stati rimossi dal database.');
} catch (\InvalidArgumentException $exception) {
    SessionManager::setFlashMessage('error', $exception->getMessage());
} catch (\Throwable $exception) {
    error_log('Errore durante l’eliminazione del film: ' . $exception->getMessage());
    SessionManager::setFlashMessage('error', 'Impossibile eliminare il film.');
}
header('Location: /manage-movies.php');
exit;
