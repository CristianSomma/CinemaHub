<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Support\SessionManager;

if (SessionManager::isAuthenticated()) {
    header('Location: /account.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sign in to CinemaHub to discover films and share your perspective on cinema.">
    <title>CinemaHub | Sign in</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/login-page.css">
    <link rel="stylesheet" href="/assets/css/auth-pages-theme.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="auth-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <?php render_flash_messages(); ?>
    <main class="auth-login">
        <div class="auth-login__intro">
            <a class="auth-login__brand" href="/" aria-label="CinemaHub home">
                <svg viewBox="0 0 32 32" width="32" height="32" aria-hidden="true"><rect x="3" y="5" width="26" height="22" rx="5" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="M10 5 7 11M19 5l-3 6M28 8l-2 4M4 18h24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="m14 13 7 4-7 4z" fill="currentColor"/></svg>
                <span>CinemaHub</span>
            </a>
            <p class="auth-login__kicker">Beyond the screen</p>
            <p class="auth-login__headline">Every film has a story. Be part of the conversation.</p>
            <ul class="auth-login__chips" aria-label="Discover CinemaHub">
                <li><span></span><span></span><span></span>Discover new stories</li>
                <li><span></span><span></span><span></span>Share your perspective</li>
            </ul>
        </div>
        <section class="auth-login__glass" aria-labelledby="auth-login-title">
            <div>
                <h1 class="auth-login__title" id="auth-login-title">Welcome back.</h1>
                <p class="auth-login__sub">Sign in to continue exploring the world of cinema.</p>
                <form class="auth-login__form" action="/actions/login.php" method="post" autocomplete="on">
                    <?= csrf_field() ?>
                    <div class="auth-login__field">
                        <label class="auth-login__label" for="auth-login-identifier">Username or email</label>
                        <input class="auth-login__input" id="auth-login-identifier" name="identifier" type="text" autocomplete="username" maxlength="254" required placeholder="Enter your username or email">
                    </div>
                    <div class="auth-login__field">
                        <label class="auth-login__label" for="auth-login-pw">Password</label>
                        <div class="auth-login__pw">
                            <input class="auth-login__input" id="auth-login-pw" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password">
                            <button class="auth-login__eye" type="button" aria-label="Show password" aria-pressed="false" aria-controls="auth-login-pw" data-pw-toggle>
                                <svg class="auth-login__eye-on" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg class="auth-login__eye-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.1M6.6 6.6C3.9 8.3 2 12 2 12s3.6 7 10 7a9.8 9.8 0 0 0 5.4-1.6M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                            </button>
                        </div>
                    </div>
                    <button class="auth-login__submit" type="submit">Sign in <span aria-hidden="true">→</span></button>
                </form>
                <p class="auth-login__foot">New to CinemaHub? <a class="auth-login__link" href="/register.php">Create an account</a></p>
                <p class="auth-login__foot ch-muted">Demo account: admin / CinemaHubDemo123!</p>
            </div>
        </section>
    </main>
    <script src="/assets/js/auth-pages.js" defer></script>
</body>
</html>
