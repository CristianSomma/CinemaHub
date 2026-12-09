<?php
/** Barra di navigazione condivisa, con collegamenti adattati alla sessione. */
use CinemaHub\Support\SessionManager;

$isLoggedIn = SessionManager::isAuthenticated();
$isAdmin = SessionManager::getRole() === 'ADMIN';
$currentPage = basename((string) ($_SERVER['PHP_SELF'] ?? 'index.php'));
?>
<div class="site-mobile-menu" id="mobile-navigation-panel" role="navigation" aria-label="Navigazione mobile">
    <div class="site-mobile-menu-header">
        <div class="site-mobile-menu-close">
            <a href="#" class="js-menu-toggle" aria-label="Chiudi il menu">
                <svg class="cl-icon" viewBox="0 0 24 24" aria-hidden="true"><path d="M18.3 5.7a1 1 0 0 0-1.4 0L12 10.6 7.1 5.7a1 1 0 1 0-1.4 1.4l4.9 4.9-4.9 4.9a1 1 0 1 0 1.4 1.4l4.9-4.9 4.9 4.9a1 1 0 0 0 1.4-1.4L13.4 12l4.9-4.9a1 1 0 0 0 0-1.4Z"/></svg>
            </a>
        </div>
    </div>
    <div class="site-mobile-menu-body"></div>
</div>
<div class="cl-hero11">
    <header class="main-navbar site-navbar" role="banner">
        <div class="cl-container">
            <div class="cl-row cl-align-items-center">
                <div class="cl-col-11 cl-col-xl-2">
                    <h1 class="cl-mb-0 site-logo"><a href="/" class="cl-text-white cl-mb-0">CinemaHub</a></h1>
                </div>
                <div class="cl-col-12 cl-col-md-10 cl-d-none cl-d-xl-block">
                    <nav class="site-navigation cl-position-relative cl-text-right" role="navigation" aria-label="Navigazione principale">
                        <ul class="site-menu js-clone-nav cl-mr-auto cl-d-none cl-d-lg-block">
                            <li class="<?= $currentPage === 'index.php' ? 'cl-active' : '' ?>"><a href="/"><span>Home</span></a></li>
                            <li class="<?= $currentPage === 'discover.php' ? 'cl-active' : '' ?>"><a href="/discover.php"><span>Discover</span></a></li>
                            <li class="<?= $currentPage === 'search.php' ? 'cl-active' : '' ?>"><a href="/search.php"><span>Search</span></a></li>
                            <?php if ($isLoggedIn): ?>
                                <li class="has-children <?= in_array($currentPage, ['account.php', 'favorites.php', 'reviews.php', 'manage-movies.php'], true) ? 'cl-active' : '' ?>">
                                    <a href="/account.php"><span><?= h(SessionManager::getUsername() ?? 'Account') ?></span></a>
                                    <ul class="cl-dropdown arrow-top">
                                        <li><a href="/account.php">My profile</a></li>
                                        <li><a href="/favorites.php">My favorites</a></li>
                                        <li><a href="/reviews.php">My reviews</a></li>
                                        <?php if ($isAdmin): ?><li><a href="/manage-movies.php">Manage films</a></li><?php endif; ?>
                                        <li>
                                            <form class="site-logout-form" action="/logout.php" method="post">
                                                <?= csrf_field() ?>
                                                <button class="site-logout-button" type="submit">Sign out</button>
                                            </form>
                                        </li>
                                    </ul>
                                </li>
                            <?php else: ?>
                                <li class="<?= $currentPage === 'login.php' ? 'cl-active' : '' ?>"><a href="/login.php"><span>Sign in</span></a></li>
                                <li><a href="/register.php"><span>Join CinemaHub</span></a></li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                </div>
                <div class="cl-d-inline-block cl-d-xl-none cl-ml-md-0 cl-mr-auto cl-py-3" style="position: relative; top: 3px">
                    <a href="#" class="site-menu-toggle js-menu-toggle cl-text-white" aria-label="Apri il menu" aria-controls="mobile-navigation-panel">
                        <span class="icon-menu cl-h3"><svg class="cl-icon" viewBox="0 0 1024 1024" aria-hidden="true"><g transform="translate(0,960) scale(1,-1)"><path d="M128 683H896V597H128ZM128 385V469H896V385ZM128 171V257H896V171Z"/></g></svg></span>
                    </a>
                </div>
            </div>
        </div>
    </header>
</div>
<script src="/assets/js/main-navbar.js" defer></script>
