<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\GenreRepository;
use CinemaHub\Repositories\MovieRepository;

$connection = DatabaseConnection::create();
$filters = [
    'q' => trim((string) ($_GET['q'] ?? '')),
    'genre_id' => $_GET['genre_id'] ?? '',
    'year_from' => $_GET['year_from'] ?? '',
    'year_to' => $_GET['year_to'] ?? '',
    'duration_min' => $_GET['duration_min'] ?? '',
];
$movies = (new MovieRepository($connection))->searchCards($filters, 200, 0);
$genres = (new GenreRepository($connection))->findAll();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Search the CinemaHub film catalogue by title, story, director, genre and release year.">
    <title>CinemaHub | Search films</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/discover-page.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/feature-updates.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="discover-page search-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="discover-main search-main">
        <?php render_flash_messages(); ?>
        <header class="discover-header search-header">
            <p class="discover-eyebrow">Find your next film</p>
            <h1>Search the catalogue.</h1>
            <p>Search titles, descriptions and directors, then narrow the results with the available film details.</p>
        </header>
        <nav class="discover-filter-bar" aria-label="Discover catalogue views">
            <a href="/discover.php">All films</a>
            <a class="is-active" href="/search.php" aria-current="page">Search</a>
        </nav>
        <section class="movie-search" aria-labelledby="movie-search-title">
            <div class="movie-search__heading">
                <p class="discover-eyebrow">Catalogue filters</p>
                <h2 id="movie-search-title">What do you remember?</h2>
                <p>Use one or more filters. Results are read directly from the CinemaHub database.</p>
            </div>
            <form class="movie-search__form" id="movie-search-form" method="get" action="/search.php">
                <div class="movie-search__field movie-search__field--wide">
                    <label for="search-keywords">Title, plot or director</label>
                    <input id="search-keywords" name="q" type="search" value="<?= h($filters['q']) ?>" placeholder="Film title, story keywords or director">
                </div>
                <div class="movie-search__field">
                    <label for="search-genre">Genre</label>
                    <select id="search-genre" name="genre_id">
                        <option value="">All genres</option>
                        <?php foreach ($genres as $genre): ?>
                            <option value="<?= (int) $genre->getId() ?>" <?= (string) $filters['genre_id'] === (string) $genre->getId() ? 'selected' : '' ?>><?= h($genre->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="movie-search__field">
                    <label for="search-year-from">Release year</label>
                    <div class="movie-search__range">
                        <input id="search-year-from" name="year_from" type="number" min="1850" max="<?= (int) date('Y') ?>" value="<?= h($filters['year_from']) ?>" placeholder="From">
                        <span aria-hidden="true">–</span>
                        <input id="search-year-to" name="year_to" type="number" min="1850" max="<?= (int) date('Y') ?>" value="<?= h($filters['year_to']) ?>" placeholder="To">
                    </div>
                </div>
                <div class="movie-search__field">
                    <label for="search-runtime">Minimum runtime (minutes)</label>
                    <input id="search-runtime" name="duration_min" type="number" min="1" max="65535" value="<?= h($filters['duration_min']) ?>" placeholder="Any duration">
                </div>
                <div class="movie-search__actions">
                    <button class="movie-search__submit" type="submit">Search films</button>
                    <a class="movie-search__reset" href="/search.php">Clear filters</a>
                </div>
            </form>
        </section>
        <section class="movie-search-results" aria-labelledby="movie-search-results-title">
            <header class="movie-search-results__header">
                <div><p class="discover-eyebrow">Your matches</p><h2 id="movie-search-results-title">Search results</h2></div>
                <p class="movie-search-results__count"><?= count($movies) ?> films</p>
            </header>
            <?php if ($movies === []): ?>
                <div class="ch-empty"><h2>No films match these filters.</h2><p>Try changing or removing one of your criteria.</p></div>
            <?php else: ?>
                <ul class="movie-card-grid">
                    <?php foreach ($movies as $movieCard): ?>
                        <?php require __DIR__ . '/../components/movie-card.php'; ?>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
