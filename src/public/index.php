<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\MovieRepository;

$connection = DatabaseConnection::create();
$movies = (new MovieRepository($connection))->searchCards([], 4, 0);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Discover films, read thoughtful reviews and share your perspective with CinemaHub.">
    <title>CinemaHub | Discover and review films</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/components/main-hero-section.css">
    <link rel="stylesheet" href="/assets/css/components/editors-picks.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body>
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <?php render_flash_messages(); ?>
    <main class="cl-hero11__main">
        <section class="cl-hero11__hero" aria-labelledby="cl-hero11-title">
            <p class="cl-hero11__kicker">Beyond the screen</p>
            <h1 class="cl-hero11__title" id="cl-hero11-title">Every Film Has a Story. What's Yours?</h1>
            <p class="cl-hero11__sub">Discover extraordinary films, explore different perspectives, and share your voice through the art of cinema.</p>
        </section>

        <section class="movie-card-demo" aria-labelledby="films-worth-discovering-title">
            <header class="movie-card-demo__head">
                <p class="movie-card-demo__eyebrow">EDITOR'S PICKS</p>
                <h2 class="movie-card-demo__title" id="films-worth-discovering-title">Films Worth Discovering</h2>
            </header>
            <?php if ($movies === []): ?>
                <p class="ch-empty">The catalogue is empty. Add films to start building CinemaHub.</p>
            <?php else: ?>
                <ul class="movie-card-grid">
                    <?php foreach ($movies as $movieCard): ?>
                        <?php require __DIR__ . '/../components/movie-card.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="ch-home-cta" aria-labelledby="home-cta-title">
            <p class="movie-card-demo__eyebrow">YOUR NEXT STORY STARTS HERE</p>
            <h2 id="home-cta-title">Find a film worth talking about.</h2>
            <p>Explore the full catalogue, compare perspectives and keep the films you love close.</p>
            <a class="dashboard-button dashboard-button--primary" href="/discover.php">Explore the catalogue</a>
        </section>
    </main>
</body>
</html>
