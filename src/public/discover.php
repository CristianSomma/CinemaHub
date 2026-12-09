<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\MovieRepository;

$connection = DatabaseConnection::create();
$movies = (new MovieRepository($connection))->searchCards([], 200, 0);
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Explore films and discover your next favourite movie.">
    <title>CinemaHub | Discover</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/components/editors-picks.css">
    <link rel="stylesheet" href="/assets/css/discover-page.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="discover-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="discover-main">
        <?php render_flash_messages(); ?>
        <header class="discover-header">
            <p class="discover-eyebrow">Explore the collection</p>
            <h1>Discover films.</h1>
            <p>Find your next story among films worth watching, discussing and remembering.</p>
        </header>
        <nav class="discover-filter-bar" aria-label="Film catalogue views">
            <a class="is-active" href="/discover.php" aria-current="page">All films</a>
            <a href="/search.php">Search</a>
        </nav>
        <section class="movie-card-demo" id="all-films" aria-labelledby="discover-films-title">
            <div class="movie-card-demo__head">
                <p class="movie-card-demo__eyebrow">THE CINEMAHUB COLLECTION</p>
                <h2 class="movie-card-demo__title" id="discover-films-title">Stories to get lost in</h2>
            </div>
            <?php if ($movies === []): ?>
                <div class="ch-empty"><h2>No films yet</h2><p>The catalogue is empty.</p></div>
            <?php else: ?>
                <ul class="movie-card-grid" aria-label="Film catalogue">
                    <?php foreach ($movies as $movieCard): ?>
                        <?php require __DIR__ . '/../components/movie-card.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
