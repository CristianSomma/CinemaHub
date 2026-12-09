<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Models\Review;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Repositories\ReviewRepository;
use CinemaHub\Support\InputSanitizer;
use CinemaHub\Support\SessionManager;

require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metodo non consentito.');
}
verify_csrf_token();

$userId = (int) SessionManager::getUserId();
$movieId = filter_var($_POST['movie_id'] ?? null, FILTER_VALIDATE_INT);
$reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT);
$rating = filter_var($_POST['rating'] ?? null, FILTER_VALIDATE_INT);
$content = InputSanitizer::sanitize($_POST['content'] ?? null);

if (!$movieId || $movieId < 1 || !$rating || $rating < 1 || $rating > 5
    || $content === '' || mb_strlen($content, 'UTF-8') > 2000) {
    SessionManager::setFlashMessage('error', 'Controlla il voto e il testo della recensione.');
    header('Location: ' . safe_return_path($_SERVER['HTTP_REFERER'] ?? null, '/discover.php'));
    exit;
}

try {
    $connection = DatabaseConnection::create();
    $movieRepository = new MovieRepository($connection);
    if ($movieRepository->findById((int) $movieId) === null) {
        throw new \InvalidArgumentException('Il film selezionato non esiste.');
    }

    $reviewRepository = new ReviewRepository($connection);
    $existingReview = $reviewRepository->findByUserAndMovie($userId, (int) $movieId);

    if ($reviewId && $reviewId > 0) {
        $ownedReview = $existingReview !== null && $existingReview->getId() === (int) $reviewId;
        if (!$ownedReview || !$reviewRepository->updateOwned((int) $reviewId, $userId, (int) $rating, $content)) {
            throw new \InvalidArgumentException('Non puoi modificare questa recensione.');
        }
        $message = 'Review updated successfully.';
    } elseif ($existingReview !== null) {
        $reviewRepository->updateOwned((int) $existingReview->getId(), $userId, (int) $rating, $content);
        $message = 'Your existing review has been updated.';
    } else {
        $review = new Review(null, $userId, (int) $movieId, (int) $rating, $content);
        $reviewRepository->create($review);
        $message = 'Review published successfully.';
    }

    SessionManager::setFlashMessage('success', $message);
    header('Location: /movie.php?id=' . (int) $movieId . '#movie-reviews');
    exit;
} catch (\InvalidArgumentException $exception) {
    SessionManager::setFlashMessage('error', $exception->getMessage());
    header('Location: /new-review.php?movie_id=' . (int) $movieId);
    exit;
} catch (\Throwable $exception) {
    error_log('Errore durante il salvataggio della recensione: ' . $exception->getMessage());
    SessionManager::setFlashMessage('error', 'Si è verificato un errore durante il salvataggio della recensione.');
    header('Location: /new-review.php?movie_id=' . (int) $movieId);
    exit;
}
