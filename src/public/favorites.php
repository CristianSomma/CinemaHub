<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\FavoriteRepository;
use CinemaHub\Support\SessionManager;

require_login();
$connection = DatabaseConnection::create();
$movieCards = (new FavoriteRepository($connection))->findCardsByUserId((int) SessionManager::getUserId());
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="The films you have saved to your CinemaHub favorites.">
    <title>CinemaHub | Favorite films</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/dashboard-pages.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="dashboard-page favorites-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="dashboard-main">
        <?php render_flash_messages(); ?>
        <header class="dashboard-header">
            <p class="dashboard-eyebrow">Your personal watchlist</p>
            <h1 class="dashboard-title">Favorite films.</h1>
            <p class="dashboard-intro">A collection of stories you want to keep close. Open a film to explore it, or remove it from your favorites whenever you like.</p>
        </header>
        <section class="dashboard-section" aria-labelledby="favorites-list-title">
            <div class="dashboard-section__heading"><div><h2 id="favorites-list-title">Saved titles</h2><p><?= count($movieCards) ?> films saved.</p></div><a class="dashboard-button" href="/discover.php">Discover films</a></div>
            <?php if ($movieCards === []): ?>
                <div class="dashboard-empty"><h2>Your collection is waiting.</h2><p>Visit Discover and press the heart on a film to add it to your favorites.</p><a class="dashboard-button dashboard-button--primary" href="/discover.php">Explore the catalogue</a></div>
            <?php else: ?>
                <div class="dashboard-movie-grid">
                    <?php foreach ($movieCards as $movieCard): ?>
                        <?php require __DIR__ . '/../components/dashboard-movie-card.php'; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
