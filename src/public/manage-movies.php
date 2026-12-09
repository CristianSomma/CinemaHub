<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

use CinemaHub\Database\DatabaseConnection;
use CinemaHub\Repositories\DirectorRepository;
use CinemaHub\Repositories\GenreRepository;
use CinemaHub\Repositories\MovieGenreRepository;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Support\SessionManager;

require_admin();
$connection = DatabaseConnection::create();
$movieRepository = new MovieRepository($connection);
$directorRepository = new DirectorRepository($connection);
$genreRepository = new GenreRepository($connection);
$movieGenreRepository = new MovieGenreRepository($connection);
$directors = $directorRepository->findAll();
$genres = $genreRepository->findAll();
$movies = $movieRepository->getAllForManagement();

$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
$editingMovie = $editId ? $movieRepository->findById($editId) : null;
$editingGenreIds = $editingMovie?->getId() !== null
    ? $movieGenreRepository->findGenreIdsByMovie((int) $editingMovie->getId())
    : [];
if ($editId && $editingMovie === null) {
    SessionManager::setFlashMessage('error', 'The selected film no longer exists.');
    header('Location: /manage-movies.php');
    exit;
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Add, edit and remove films in the CinemaHub catalogue.">
    <title>CinemaHub | Manage films</title>
    <link rel="stylesheet" href="/assets/css/components/main-navbar.css">
    <link rel="stylesheet" href="/assets/css/cinemahub-theme.css">
    <link rel="stylesheet" href="/assets/css/dashboard-pages.css">
    <link rel="stylesheet" href="/assets/css/integration.css">
</head>
<body class="dashboard-page manage-movies-page">
    <?php require __DIR__ . '/../components/site-header.php'; ?>
    <main class="dashboard-main">
        <?php render_flash_messages(); ?>
        <header class="dashboard-header">
            <p class="dashboard-eyebrow">Catalogue administration</p>
            <h1 class="dashboard-title">Manage the films.</h1>
            <p class="dashboard-intro">Create new film records and keep the CinemaHub catalogue accurate. Select a film below to edit its information or remove it from the catalogue.</p>
        </header>

        <section class="dashboard-section" aria-labelledby="movie-editor-title">
            <div class="dashboard-section__heading">
                <div><h2 id="movie-editor-title"><?= $editingMovie ? 'Edit film' : 'Add a film' ?></h2><p><?= $editingMovie ? 'Update the selected film record.' : 'Add a new title to the catalogue.' ?></p></div>
                <?php if ($editingMovie): ?><a class="dashboard-button" href="/manage-movies.php">Cancel editing</a><?php endif; ?>
            </div>
            <div class="dashboard-panel">
                <form class="dashboard-form" action="/actions/save_movie.php" method="post" enctype="multipart/form-data">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $editingMovie?->getId() ?? '' ?>">
                    <div class="dashboard-field"><label for="film-title">Title *</label><input id="film-title" name="title" type="text" maxlength="255" required value="<?= h($editingMovie?->getTitle() ?? '') ?>" placeholder="Film title"></div>
                    <div class="dashboard-field"><label for="film-director">Director *</label>
                        <select id="film-director" name="director_id" required>
                            <option value="">Select a director</option>
                            <?php foreach ($directors as $director): ?>
                                <option value="<?= (int) $director->getId() ?>" <?= (int) ($editingMovie?->getDirectorId() ?? 0) === (int) $director->getId() ? 'selected' : '' ?>><?= h($director->getFirstName() . ' ' . $director->getLastName()) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="dashboard-field"><label for="film-year">Release year *</label><input id="film-year" name="release_year" type="number" min="1850" max="<?= (int) date('Y') ?>" required value="<?= h($editingMovie?->getReleaseYear() ?? '') ?>" placeholder="2026"></div>
                    <div class="dashboard-field"><label for="film-runtime">Runtime (minutes) *</label><input id="film-runtime" name="duration_minutes" type="number" min="1" max="65535" required value="<?= h($editingMovie?->getDurationMinutes() ?? '') ?>" placeholder="120"></div>
                    <div class="dashboard-field"><label for="film-us-rating">USA age rating</label>
                        <select id="film-us-rating" name="usa_rating">
                            <option value="">Not specified</option>
                            <?php foreach (['G', 'PG', 'PG-13', 'R', 'NC-17'] as $ratingOption): ?>
                                <option value="<?= h($ratingOption) ?>" <?= $editingMovie?->getUsaRating() === $ratingOption ? 'selected' : '' ?>><?= h($ratingOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="dashboard-field"><label for="film-it-rating">Italian age rating</label>
                        <select id="film-it-rating" name="it_rating">
                            <option value="">Not specified</option>
                            <?php foreach (['T', '6', '10', '14', '18'] as $ratingOption): ?>
                                <option value="<?= h($ratingOption) ?>" <?= $editingMovie?->getItalianRating() === $ratingOption ? 'selected' : '' ?>><?= h($ratingOption) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="dashboard-field dashboard-field--full"><label for="film-genres">Genres</label>
                        <select id="film-genres" name="genre_ids[]" multiple size="5">
                            <?php foreach ($genres as $genre): ?>
                                <option value="<?= (int) $genre->getId() ?>" <?= in_array((int) $genre->getId(), $editingGenreIds, true) ? 'selected' : '' ?>><?= h($genre->getName()) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="ch-form-note">Select one or more genres. Hold Ctrl or Command to select multiple values.</small>
                    </div>
                    <div class="dashboard-field dashboard-field--full"><label for="film-synopsis">Synopsis</label><textarea id="film-synopsis" name="description" rows="4" maxlength="5000" placeholder="Write a synopsis of the film..."><?= h($editingMovie?->getDescription() ?? '') ?></textarea></div>
                    <div class="dashboard-field dashboard-field--full">
                        <label for="film-poster">Poster image <?= $editingMovie ? '(optional, replaces the current poster)' : '(optional)' ?></label>
                        <input id="film-poster" name="poster" type="file" accept="image/jpeg,image/png,image/webp">
                        <small class="ch-form-note">Allowed formats: JPG, PNG and WebP. Maximum size: 5 MB.</small>
                        <?php if ($editingMovie && $editingMovie->getPosterPath()): ?>
                            <div class="ch-poster-option"><img src="<?= h(poster_src($editingMovie->getPosterPath())) ?>" alt="Current poster"><span>Current poster. Leave the field empty to keep it.</span></div>
                        <?php endif; ?>
                    </div>
                    <div class="dashboard-form__actions">
                        <button class="dashboard-button dashboard-button--primary" type="submit"><?= $editingMovie ? 'Save changes' : 'Add film' ?></button>
                        <?php if ($editingMovie): ?><a class="dashboard-button dashboard-button--quiet" href="/manage-movies.php">Cancel editing</a><?php endif; ?>
                        <p class="dashboard-form__hint">Fields marked with * are required.</p>
                    </div>
                </form>
            </div>
        </section>

        <section class="dashboard-section" aria-labelledby="movie-catalogue-title">
            <div class="dashboard-section__heading"><div><h2 id="movie-catalogue-title">Catalogue</h2><p><?= count($movies) ?> films currently listed.</p></div></div>
            <?php if ($movies === []): ?>
                <div class="dashboard-empty"><h2>No films in the catalogue</h2><p>Add the first film using the form above.</p></div>
            <?php else: ?>
                <div class="dashboard-movie-management-list">
                    <?php foreach ($movies as $movie): ?>
                        <article class="ch-admin-row">
                            <img class="ch-poster-thumb" src="<?= h(poster_src($movie['poster_url'] ?? null)) ?>" alt="Poster of <?= h($movie['title']) ?>">
                            <div>
                                <h3><?= h($movie['title']) ?></h3>
                                <p><?= (int) $movie['release_year'] ?> · <?= h($movie['director_name']) ?> · <?= h((string) ($movie['genre_ids'] ? 'Genres: ' . $movie['genre_ids'] : 'No genres assigned')) ?></p>
                            </div>
                            <div class="ch-admin-actions">
                                <a class="dashboard-button" href="/manage-movies.php?edit=<?= (int) $movie['id'] ?>">Edit</a>
                                <form action="/actions/delete_movie.php" method="post" onsubmit="return confirm('Delete this film? Its reviews and favorites will also be removed.');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="movie_id" value="<?= (int) $movie['id'] ?>">
                                    <button class="dashboard-button dashboard-button--danger" type="submit">Delete</button>
                                </form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </main>
</body>
</html>
