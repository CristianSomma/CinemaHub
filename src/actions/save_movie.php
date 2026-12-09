<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Models\Movie;
use CinemaHub\Repositories\DirectorRepository;
use CinemaHub\Repositories\GenreRepository;
use CinemaHub\Repositories\MovieGenreRepository;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Services\MovieService;
use CinemaHub\Services\PosterUploader;
use CinemaHub\Support\InputSanitizer;
use CinemaHub\Support\SessionManager;
use CinemaHub\Support\Validator;

require_admin();
$movieService = null;
$previousPosterPath = null;
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metodo non consentito.');
}
verify_csrf_token();

try {
    $idValue = $_POST['id'] ?? '';
    $movieId = $idValue === '' ? null : Validator::parseInteger($idValue);
    $title = InputSanitizer::sanitize($_POST['title'] ?? null);
    $directorId = Validator::parseInteger($_POST['director_id'] ?? null);
    $releaseYear = Validator::parseInteger($_POST['release_year'] ?? null);
    $duration = Validator::parseInteger($_POST['duration_minutes'] ?? null);
    $usaRating = InputSanitizer::nullableString($_POST['usa_rating'] ?? null);
    $italianRating = InputSanitizer::nullableString($_POST['it_rating'] ?? null);
    $description = InputSanitizer::nullableString($_POST['description'] ?? null);
    $submittedGenreIds = $_POST['genre_ids'] ?? [];
    if (!is_array($submittedGenreIds)) {
        throw new \InvalidArgumentException('Selezione dei generi non valida.');
    }

    $movie = new Movie(
        $movieId,
        $title,
        $directorId,
        $releaseYear,
        $duration,
        $usaRating,
        $italianRating,
        $description,
        null
    );

    $connection = DatabaseConnection::create();
    $movieRepository = new MovieRepository($connection);
    $directorRepository = new DirectorRepository($connection);
    $genreRepository = new GenreRepository($connection);
    $genreIds = [];
    foreach ($submittedGenreIds as $value) {
        $genreId = Validator::parseInteger($value);
        if ($genreRepository->findById($genreId) === null) {
            throw new \InvalidArgumentException('Uno dei generi selezionati non esiste.');
        }
        $genreIds[] = $genreId;
    }

    $connection->begin_transaction();
    $movieService = new MovieService($movieRepository, $directorRepository, new PosterUploader());

    if ($movieId === null) {
        $movieService->create($movie, $_FILES['poster'] ?? null);
        $movieId = (int) $connection->insert_id;
        $successMessage = 'Film aggiunto al catalogo.';
    } else {
        $existingMovie = $movieRepository->findById($movieId);
        if ($existingMovie === null) {
            throw new \InvalidArgumentException('Il film da modificare non esiste più.');
        }
        $previousPosterPath = $existingMovie->getPosterPath();
        $movieService->update($movie, $_FILES['poster'] ?? null);
        $successMessage = 'Film aggiornato correttamente.';
    }

    (new MovieGenreRepository($connection))->sync($movieId, $genreIds);
    $connection->commit();

    // La vecchia locandina si elimina solo quando il nuovo percorso è stato confermato nel DB.
    $newPosterPath = $movieService->getLastUploadedPosterPath();
    if ($previousPosterPath !== null && $newPosterPath !== null && $previousPosterPath !== $newPosterPath) {
        (new PosterUploader())->delete($previousPosterPath);
    }

    SessionManager::setFlashMessage('success', $successMessage);
    header('Location: /manage-movies.php');
    exit;
} catch (\InvalidArgumentException $exception) {
    if (isset($connection)) {
        try { $connection->rollback(); } catch (\Throwable) { }
    }
    if ($movieService instanceof MovieService) {
        $movieService->cleanupLastUploadedPoster();
    }
    SessionManager::setFlashMessage('error', $exception->getMessage());
    header('Location: /manage-movies.php' . (!empty($movieId) ? '?edit=' . (int) $movieId : ''));
    exit;
} catch (\Throwable $exception) {
    if (isset($connection)) {
        try { $connection->rollback(); } catch (\Throwable) { }
    }
    if ($movieService instanceof MovieService) {
        $movieService->cleanupLastUploadedPoster();
    }
    error_log('Errore durante il salvataggio del film: ' . $exception->getMessage());
    SessionManager::setFlashMessage('error', 'Si è verificato un errore durante il salvataggio del film.');
    header('Location: /manage-movies.php' . (!empty($movieId) ? '?edit=' . (int) $movieId : ''));
    exit;
}
