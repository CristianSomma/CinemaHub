<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\ReviewRepository;

$reviewId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$reviewId || $reviewId < 1) {
    http_response_code(404);
    exit('Recensione non trovata.');
}

$connection = DatabaseConnection::create();
$review = (new ReviewRepository($connection))->findDetailedById($reviewId);
if ($review === null) {
    http_response_code(404);
    exit('Recensione non trovata.');
}
$author = display_user_name($review);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Read a CinemaHub community review.">
    <title>Review of <?= h($review['movie_title']) ?> | CinemaHub</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/components/reviews.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/feature-updates.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="review-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="review-detail-main">
        <a class="review-back-link" href="/movie.php?id=<?= (int) $review['movie_id'] ?>#movie-reviews">← Back to the film</a>
        <article class="review-detail" aria-labelledby="review-detail-title">
            <p class="review-detail__eyebrow">Community review · <?= h($review['movie_title']) ?> (<?= (int) $review['release_year'] ?>)</p>
            <h1 id="review-detail-title">Review of <?= h($review['movie_title']) ?></h1>
            <div class="review-detail__meta">
                <span class="review-detail__stars" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></span>
                <span><?= h($author) ?></span>
                <time datetime="<?= h(date('c', strtotime((string) $review['created_at']))) ?>"><?= h(date('M j, Y', strtotime((string) $review['created_at']))) ?></time>
            </div>
            <div class="review-detail__body"><p><?= nl2br(h($review['content'] ?? '')) ?></p></div>
            <footer class="review-detail__footer"><span>Written by <strong><?= h($author) ?></strong></span><a href="/movie.php?id=<?= (int) $review['movie_id'] ?>#movie-reviews">More reviews of this film</a></footer>
        </article>
    </main>
</body>
</html>
