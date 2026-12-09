<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\FavoriteRepository;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Repositories\ReviewRepository;
use CinemaHub\Support\SessionManager;

$movieId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$movieId || $movieId < 1) {
    http_response_code(404);
    exit('Film non trovato.');
}

$connection = DatabaseConnection::create();
$movieRepository = new MovieRepository($connection);
$movie = $movieRepository->findDetailsById($movieId);
if ($movie === null) {
    http_response_code(404);
    exit('Film non trovato.');
}

$reviewRepository = new ReviewRepository($connection);
$reviews = $reviewRepository->findDetailedByMovie($movieId);
$isLoggedIn = SessionManager::isAuthenticated();
$isFavorite = false;
$ownReview = null;
if ($isLoggedIn) {
    $userId = (int) SessionManager::getUserId();
    $isFavorite = (new FavoriteRepository($connection))->exists($userId, $movieId);
    $ownReview = $reviewRepository->findByUserAndMovie($userId, $movieId);
}

$genreList = array_values(array_filter(array_map('trim', explode(',', (string) ($movie['genres'] ?? '')))));
$rating = max(0.0, min(5.0, (float) ($movie['average_rating'] ?? 0)));
$starCount = (int) round($rating);
$poster = poster_src($movie['poster_url'] ?? null);
$description = trim((string) ($movie['description'] ?? ''));
$description = $description !== '' ? $description : 'No synopsis is available for this film yet.';

// Ricava le iniziali da mostrare nell'avatar della recensione.
$makeInitials = static function (string $name): string {
    $parts = preg_split('/\s+/u', trim($name)) ?: [];
    $initials = '';
    foreach (array_slice($parts, 0, 2) as $part) {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1, 'UTF-8'), 'UTF-8');
    }
    return $initials !== '' ? $initials : 'CH';
};
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Film details and community reviews on CinemaHub.">
    <title><?= h($movie['title']) ?> | CinemaHub</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/movie-page.css">
    <link rel="stylesheet" href="/assets/css/components/reviews.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/feature-updates.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="movie-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>

    <main class="movie-main" data-movie-page>
        <?php render_flash_messages(); ?>

        <section class="movie-hero" aria-labelledby="movie-title">
            <div class="movie-hero__hero">
                <div class="movie-hero__media">
                    <figure class="movie-hero__frame">
                        <img
                            class="movie-hero__img"
                            src="<?= h($poster) ?>"
                            width="900"
                            height="1100"
                            alt="Poster for <?= h($movie['title']) ?>"
                        >
                    </figure>
                </div>

                <div class="movie-hero__info">
                    <p class="movie-hero__eyebrow">
                        <?php if ($genreList !== []): ?>
                            <?php foreach ($genreList as $genre): ?>
                                <span><?= h($genre) ?></span>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <span>CinemaHub collection</span>
                        <?php endif; ?>
                    </p>
                    <h1 class="movie-hero__title" id="movie-title"><?= h($movie['title']) ?></h1>
                    <p class="movie-hero__rating">
                        <span class="movie-hero__stars" aria-label="<?= number_format($rating, 1) ?> out of 5 stars"><?= str_repeat('★', $starCount) . str_repeat('☆', 5 - $starCount) ?></span>
                        <span>
                            <?= number_format($rating, 1) ?> out of 5 ·
                            <a href="#movie-reviews"><?= (int) $movie['reviews_count'] ?> reviews</a>
                        </span>
                    </p>
                    <p class="movie-hero__stock">
                        <span class="movie-hero__stock-text">
                            <a href="#movie-details"><?= h($movie['director_name']) ?></a>
                        </span>
                    </p>
                    <p class="movie-hero__desc"><?= h($description) ?></p>

                    <div class="movie-hero__buy">
                        <?php if ($isLoggedIn): ?>
                            <a class="movie-hero__add" href="/new-review.php?movie_id=<?= $movieId ?>">
                                <?= $ownReview !== null ? 'Edit your review' : 'Write a review' ?>
                            </a>
                            <form action="/actions/toggle_favorite.php" method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="movie_id" value="<?= $movieId ?>">
                                <input type="hidden" name="return_to" value="/movie.php?id=<?= $movieId ?>">
                                <button
                                    class="movie-hero__wish"
                                    type="submit"
                                    aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>"
                                    aria-label="<?= $isFavorite ? 'Remove from favourites' : 'Add to favourites' ?>"
                                ><?= $isFavorite ? '♥' : '♡' ?></button>
                            </form>
                        <?php else: ?>
                            <a class="movie-hero__add" href="/login.php">Sign in to review</a>
                        <?php endif; ?>
                    </div>

                    <ul class="movie-hero__perks">
                        <li><?= (int) $movie['release_year'] ?></li>
                        <li><?= h(format_runtime((int) $movie['duration_minutes'])) ?></li>
                        <li>
                            IT: <?= h($movie['it_rating'] ?: 'n/a') ?> ·
                            US: <?= h($movie['usa_rating'] ?: 'n/a') ?>
                        </li>
                    </ul>
                </div>
            </div>
        </section>

        <section class="movie-details" id="movie-details" aria-labelledby="movie-details-title">
            <p class="movie-section-heading__eyebrow">Film information</p>
            <h2 id="movie-details-title">About the film</h2>
            <dl class="movie-details__list">
                <div><dt>Director</dt><dd><?= h($movie['director_name']) ?></dd></div>
                <div><dt>Release year</dt><dd><?= (int) $movie['release_year'] ?></dd></div>
                <div><dt>Genres</dt><dd><?= h($genreList !== [] ? implode(', ', $genreList) : 'Not specified') ?></dd></div>
                <div><dt>Runtime</dt><dd><?= (int) $movie['duration_minutes'] ?> minutes</dd></div>
                <div><dt>Italian age rating</dt><dd><?= h($movie['it_rating'] ?: 'Not specified') ?></dd></div>
                <div><dt>USA age rating</dt><dd><?= h($movie['usa_rating'] ?: 'Not specified') ?></dd></div>
            </dl>
        </section>

        <section class="movie-reviews" id="movie-reviews" aria-labelledby="movie-reviews-title">
            <header class="movie-section-heading">
                <div>
                    <p class="movie-section-heading__eyebrow">From the community</p>
                    <h2 id="movie-reviews-title">Audience reviews</h2>
                </div>
                <?php if ($isLoggedIn): ?>
                    <a href="/new-review.php?movie_id=<?= $movieId ?>">
                        <?= $ownReview !== null ? 'Edit your review' : 'Write a review' ?>
                    </a>
                <?php else: ?>
                    <a href="/login.php">Sign in to review</a>
                <?php endif; ?>
            </header>

            <?php if ($reviews === []): ?>
                <p class="movie-reviews__empty">There are no community reviews for this film yet. Be the first to share your perspective.</p>
            <?php else: ?>
                <div class="movie-review-carousel" data-review-carousel>
                    <div class="movie-review-carousel__viewport" tabindex="0" aria-label="Audience reviews">
                        <div class="review-card-grid movie-review-carousel__track">
                            <?php foreach ($reviews as $index => $review): ?>
                                <?php
                                $author = display_user_name($review);
                                $authorInitials = $makeInitials($author);
                                $reviewRating = max(1, min(5, (int) $review['rating']));
                                $createdAt = strtotime((string) $review['created_at']);
                                $formattedDate = $createdAt !== false ? date('M j, Y', $createdAt) : '';
                                $isCritic = ($review['role'] ?? '') === 'CRITIC';
                                ?>
                                <article class="review-card<?= $index % 2 === 1 ? ' review-card--dark' : '' ?>">
                                    <a
                                        class="review-card__hit-area"
                                        href="/review.php?id=<?= (int) $review['id'] ?>"
                                        aria-label="Read <?= h($author) ?>'s full review"
                                    ></a>
                                    <div class="review-card__top">
                                        <span class="review-card__logo">CinemaHub <?= $isCritic ? 'critic' : 'member' ?></span>
                                        <p class="review-card__stars" aria-label="<?= $reviewRating ?> out of 5 stars"><?= str_repeat('★', $reviewRating) . str_repeat('☆', 5 - $reviewRating) ?></p>
                                    </div>
                                    <h3 class="review-card__title">Review of <?= h($movie['title']) ?></h3>
                                    <blockquote class="review-card__quote">
                                        <p class="review-card__excerpt"><?= h($review['content'] ?: 'The author left a rating without adding a written comment.') ?></p>
                                    </blockquote>
                                    <footer class="review-card__by">
                                        <span class="review-card__avatar" aria-hidden="true"><?= h($authorInitials) ?></span>
                                        <span class="review-card__who">
                                            <span class="review-card__name"><?= h($author) ?></span>
                                            <span class="review-card__role"><?= $isCritic ? 'CinemaHub critic' : 'Community member' ?><?= $formattedDate !== '' ? ' · ' . h($formattedDate) : '' ?></span>
                                        </span>
                                        <span class="review-card__read-more">Read review <span aria-hidden="true">↗</span></span>
                                    </footer>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="movie-review-carousel__controls">
                        <p class="movie-review-carousel__hint">Select a review to read the full text.</p>
                        <div class="movie-review-carousel__buttons">
                            <button type="button" class="movie-review-carousel__button" data-review-previous aria-label="Previous reviews">←</button>
                            <button type="button" class="movie-review-carousel__button" data-review-next aria-label="Next reviews">→</button>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </section>
    </main>

    <script src="/assets/js/movie-reviews-carousel.js" defer></script>
</body>
</html>
