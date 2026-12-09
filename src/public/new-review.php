<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Repositories\ReviewRepository;
use CinemaHub\Support\SessionManager;

require_login();
$movieId = filter_input(INPUT_GET, 'movie_id', FILTER_VALIDATE_INT);
if (!$movieId || $movieId < 1) {
    http_response_code(400);
    exit('Seleziona un film prima di scrivere una recensione.');
}

$connection = DatabaseConnection::create();
$movie = (new MovieRepository($connection))->findDetailsById($movieId);
if ($movie === null) {
    http_response_code(404);
    exit('Film non trovato.');
}

$review = (new ReviewRepository($connection))->findByUserAndMovie((int) SessionManager::getUserId(), $movieId);
$isEditing = $review !== null;
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Write or update a film review for the CinemaHub community.">
    <title><?= $isEditing ? 'Edit your review' : 'Write a review' ?> | CinemaHub</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/new-review-page.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/feature-updates.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="new-review-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="review-form-demo">
        <?php render_flash_messages(); ?>
        <section class="review-form" aria-labelledby="review-form-title">
            <header class="review-form__head">
                <span class="review-form__logo" aria-hidden="true">CH</span>
                <div>
                    <p class="review-form__eyebrow">CinemaHub · Community review</p>
                    <h1 class="review-form__title" id="review-form-title"><?= $isEditing ? 'Update your perspective.' : 'Share your perspective.' ?></h1>
                    <p class="review-form__intro">Tell the community what you thought about this film. Your review can help someone discover their next favourite story.</p>
                </div>
            </header>
            <div class="review-form__movie">
                <img class="review-form__movie-poster" src="<?= h(poster_src($movie['poster_url'])) ?>" alt="Locandina di <?= h($movie['title']) ?>">
                <div><p class="review-form__movie-label">You are reviewing</p><h2 class="review-form__movie-title"><?= h($movie['title']) ?></h2><p class="review-form__movie-meta"><?= (int) $movie['release_year'] ?> · <?= h($movie['director_name']) ?></p></div>
                <a class="review-form__movie-change" href="/discover.php">Choose another film</a>
            </div>
            <form class="review-form__form" action="/actions/save_review.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="movie_id" value="<?= $movieId ?>">
                <input type="hidden" name="review_id" value="<?= $review?->getId() ?? '' ?>">
                <fieldset class="review-form__group">
                    <legend class="review-form__legend">Your rating <span class="review-form__req">Required</span></legend>
                    <div class="review-form__rating">
                        <div class="review-form__stars">
                            <?php for ($star = 1; $star <= 5; $star++): ?>
                                <label class="review-form__star">
                                    <input class="review-form__vh" type="radio" name="rating" value="<?= $star ?>" <?= (int) ($review?->getRating() ?? 0) === $star ? 'checked' : '' ?> <?= $star === 1 ? 'required' : '' ?>>
                                    <svg viewBox="0 0 24 24" width="36" height="36" aria-hidden="true"><path d="m12 2.8 2.8 5.7 6.3.9-4.6 4.4 1.1 6.3L12 17.1l-5.6 3 1.1-6.3-4.6-4.4 6.3-.9L12 2.8Z"/></svg>
                                    <span class="review-form__vh"><?= $star ?> <?= $star === 1 ? 'star' : 'stars' ?></span>
                                </label>
                            <?php endfor; ?>
                        </div>
                    </div>
                </fieldset>
                <div class="review-form__group">
                    <label class="review-form__legend" for="review-form-comments">Your review <span class="review-form__req">Required</span></label>
                    <textarea class="review-form__textarea" id="review-form-comments" name="content" rows="7" maxlength="2000" required placeholder="What stood out to you? What worked, and what stayed with you?"><?= h($review?->getContent() ?? '') ?></textarea>
                    <p class="review-form__count">Maximum 2,000 characters. Your review is saved to your CinemaHub account.</p>
                </div>
                <div class="review-form__actions">
                    <button class="review-form__submit" type="submit"><?= $isEditing ? 'Save changes' : 'Publish review' ?></button>
                    <p class="review-form__fine">You can edit or delete your review from your account.</p>
                </div>
            </form>
        </section>
    </main>
</body>
</html>
