<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\ReviewRepository;
use CinemaHub\Support\SessionManager;

require_login();
$connection = DatabaseConnection::create();
$reviews = (new ReviewRepository($connection))->findDetailedByUser((int) SessionManager::getUserId());
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Manage the reviews you have published on CinemaHub.">
    <title>CinemaHub | My reviews</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/dashboard-pages.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="dashboard-page my-reviews-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="dashboard-main">
        <?php render_flash_messages(); ?>
        <header class="dashboard-header">
            <p class="dashboard-eyebrow">Your voice in the community</p>
            <h1 class="dashboard-title">Your reviews.</h1>
            <p class="dashboard-intro">Every review is part of your film journey. Open the published version, update your thoughts or remove a review.</p>
        </header>
        <section class="dashboard-section" aria-labelledby="my-reviews-title">
            <div class="dashboard-section__heading"><div><h2 id="my-reviews-title">Published by you</h2><p><?= count($reviews) ?> reviews in your library.</p></div><a class="dashboard-button" href="/discover.php">Find a film to review</a></div>
            <?php if ($reviews === []): ?>
                <div class="dashboard-empty"><h2>No reviews yet.</h2><p>Choose a film from Discover and share your perspective with the community.</p><a class="dashboard-button dashboard-button--primary" href="/discover.php">Discover films</a></div>
            <?php else: ?>
                <div class="dashboard-review-list">
                    <?php foreach ($reviews as $review): ?>
                        <article class="dashboard-review-card">
                            <div class="dashboard-review-card__header">
                                <div>
                                    <p class="dashboard-review-card__eyebrow"><?= h($review['movie_title']) ?> · <?= (int) $review['release_year'] ?></p>
                                    <h2 class="dashboard-review-card__title">Your review</h2>
                                </div>
                                <span class="dashboard-review-card__rating" aria-label="<?= (int) $review['rating'] ?> out of 5 stars"><?= str_repeat('★', (int) $review['rating']) . str_repeat('☆', 5 - (int) $review['rating']) ?></span>
                            </div>
                            <p class="dashboard-review-card__excerpt"><?= h($review['content']) ?></p>
                            <footer class="dashboard-review-card__footer">
                                <time class="dashboard-review-card__date" datetime="<?= h(date('c', strtotime((string) $review['created_at']))) ?>">Published <?= h(date('M j, Y', strtotime((string) $review['created_at']))) ?></time>
                                <div class="dashboard-review-card__actions">
                                    <a class="dashboard-button" href="/review.php?id=<?= (int) $review['id'] ?>">View review</a>
                                    <a class="dashboard-button" href="/new-review.php?movie_id=<?= (int) $review['movie_id'] ?>">Edit</a>
                                    <form action="/actions/delete_review.php" method="post" onsubmit="return confirm('Delete this review?');">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>">
                                        <button class="dashboard-button dashboard-button--danger" type="submit">Delete</button>
                                    </form>
                                </div>
                            </footer>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
