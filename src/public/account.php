<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\FavoriteRepository;
use CinemaHub\Repositories\ReviewRepository;
use CinemaHub\Repositories\UserRepository;
use CinemaHub\Support\SessionManager;

require_login();
$connection = DatabaseConnection::create();
$userId = (int) SessionManager::getUserId();
$user = (new UserRepository($connection))->findProfileById($userId);
if ($user === null) {
    SessionManager::logout();
    header('Location: /login.php');
    exit;
}
$favoritesCount = (new FavoriteRepository($connection))->countByUser($userId);
$reviewsCount = (new ReviewRepository($connection))->countByUser($userId);
$displayName = display_user_name($user);
$initials = mb_strtoupper(mb_substr((string) ($user['first_name'] ?: $user['username']), 0, 1, 'UTF-8') . mb_substr((string) ($user['last_name'] ?: ''), 0, 1, 'UTF-8'), 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Your CinemaHub member profile and activity.">
    <title>CinemaHub | My account</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/dashboard-pages.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="dashboard-page account-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="dashboard-main">
        <?php render_flash_messages(); ?>
        <header class="dashboard-header">
            <p class="dashboard-eyebrow">Member space</p>
            <h1 class="dashboard-title">Your account.</h1>
            <p class="dashboard-intro">A place for your film collection, your reviews and everything you have shared with the CinemaHub community.</p>
        </header>
        <section class="dashboard-panel account-profile" aria-labelledby="account-profile-name">
            <div class="account-avatar" aria-hidden="true"><?= h($initials) ?></div>
            <div>
                <h2 class="account-profile__name" id="account-profile-name"><?= h($displayName) ?></h2>
                <p class="account-profile__username">@<?= h($user['username']) ?></p>
                <p class="account-profile__bio">Your film collection and reviews are stored in the CinemaHub database.</p>
            </div>
            <span class="account-profile__badge"><?= h(ucfirst(strtolower((string) $user['role']))) ?> account</span>
        </section>
        <section class="dashboard-section" aria-label="Account activity">
            <div class="dashboard-stat-grid">
                <article class="dashboard-stat"><span class="dashboard-stat__value"><?= $favoritesCount ?></span><span class="dashboard-stat__label">Films in your favorites</span></article>
                <article class="dashboard-stat"><span class="dashboard-stat__value"><?= $reviewsCount ?></span><span class="dashboard-stat__label">Reviews published</span></article>
                <article class="dashboard-stat"><span class="dashboard-stat__value"><?= h(date('Y', strtotime((string) $user['created_at']))) ?></span><span class="dashboard-stat__label">Member since</span></article>
            </div>
        </section>
        <section class="dashboard-section" aria-labelledby="account-shortcuts-title">
            <div class="dashboard-section__heading"><div><h2 id="account-shortcuts-title">Your CinemaHub</h2><p>Jump back into the parts of the community you use most.</p></div></div>
            <div class="dashboard-link-grid">
                <a class="dashboard-link-card" href="/favorites.php"><span class="dashboard-link-card__icon" aria-hidden="true">♡</span><h3>Favorite films</h3><p>Return to the films you have saved.</p></a>
                <a class="dashboard-link-card" href="/reviews.php"><span class="dashboard-link-card__icon" aria-hidden="true">✎</span><h3>Your reviews</h3><p>Read, edit or remove your published reviews.</p></a>
                <?php if (SessionManager::getRole() === 'ADMIN'): ?>
                    <a class="dashboard-link-card" href="/manage-movies.php"><span class="dashboard-link-card__icon" aria-hidden="true">＋</span><h3>Manage films</h3><p>Add new films or update the catalogue.</p></a>
                <?php else: ?>
                    <a class="dashboard-link-card" href="/discover.php"><span class="dashboard-link-card__icon" aria-hidden="true">⌕</span><h3>Discover films</h3><p>Explore the complete CinemaHub catalogue.</p></a>
                <?php endif; ?>
            </div>
        </section>
        <section class="dashboard-section" aria-labelledby="account-details-title">
            <div class="dashboard-section__heading"><div><h2 id="account-details-title">Account details</h2><p>Your registered account information.</p></div></div>
            <div class="dashboard-panel">
                <dl class="account-details-list">
                    <div><dt>Display name</dt><dd><?= h($displayName) ?></dd></div>
                    <div><dt>Email address</dt><dd><?= h($user['email']) ?></dd></div>
                    <div><dt>Username</dt><dd>@<?= h($user['username']) ?></dd></div>
                    <div><dt>Account type</dt><dd><?= h($user['role']) ?></dd></div>
                </dl>
            </div>
        </section>
    </main>
</body>
</html>
