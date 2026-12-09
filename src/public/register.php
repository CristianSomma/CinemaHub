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
    <meta name="description" content="Create your CinemaHub account and join a community of film lovers.">
    <title>CinemaHub | Create an account</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/registration-page.css">
    <link rel="stylesheet" href="/assets/css/auth-pages-theme.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="auth-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <?php render_flash_messages(); ?>
    <main class="auth-register-demo">
        <section class="auth-register" aria-labelledby="auth-register-title">
            <a class="auth-register__brand" href="/" aria-label="CinemaHub home">CinemaHub</a>
            <form class="auth-register__form" action="/actions/register.php" method="post" autocomplete="on">
                <?= csrf_field() ?>
                <h1 class="auth-register__title" id="auth-register-title">Join CinemaHub.</h1>
                <p class="auth-register__sub">Create your account, discover remarkable films and share your perspective with a community that loves cinema.</p>
                <div class="auth-register__field">
                    <label class="auth-register__label" for="auth-register-username">Username</label>
                    <input class="auth-register__input" id="auth-register-username" name="username" type="text" autocomplete="username" minlength="3" maxlength="30" pattern="[A-Za-z0-9_]+" required placeholder="Choose a username">
                    <p class="auth-register__hint">Use 3 to 30 letters, numbers or underscores.</p>
                </div>
                <div class="auth-register__field">
                    <label class="auth-register__label" for="auth-register-email">Email</label>
                    <input class="auth-register__input" id="auth-register-email" name="email" type="email" autocomplete="email" maxlength="254" required placeholder="you@example.com">
                </div>
                <div class="auth-register__field">
                    <label class="auth-register__label" for="auth-register-pw">Password</label>
                    <div class="auth-register__pw">
                        <input class="auth-register__input" id="auth-register-pw" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72" required placeholder="Create a password">
                        <button class="auth-register__show" type="button" aria-label="Show password" aria-pressed="false" aria-controls="auth-register-pw" data-pw-toggle><span data-pw-toggle-label>Show</span><span class="auth-register__vh"> password</span></button>
                    </div>
                    <p class="auth-register__hint">Use at least 8 characters.</p>
                </div>
                <div class="auth-register__field">
                    <label class="auth-register__label" for="auth-register-first-name">First name <span class="auth-register__optional">(optional)</span></label>
                    <input class="auth-register__input" id="auth-register-first-name" name="first_name" type="text" autocomplete="given-name" maxlength="100" placeholder="Your first name">
                </div>
                <div class="auth-register__field">
                    <label class="auth-register__label" for="auth-register-last-name">Last name <span class="auth-register__optional">(optional)</span></label>
                    <input class="auth-register__input" id="auth-register-last-name" name="last_name" type="text" autocomplete="family-name" maxlength="100" placeholder="Your last name">
                </div>
                <div class="auth-register__field">
                    <label class="auth-register__label" for="auth-register-role">Account type</label>
                    <select class="auth-register__input auth-register__select" id="auth-register-role" name="role" required>
                        <option value="USER" selected>User</option>
                        <option value="CRITIC">Critic</option>
                    </select>
                </div>
                <button class="auth-register__submit" type="submit">Create account</button>
                <p class="auth-register__foot">Already have an account? <a class="auth-register__link" href="/login.php">Sign in</a></p>
            </form>
        </section>
    </main>
    <script src="/assets/js/auth-pages.js" defer></script>
</body>
</html>
