<?php
/** Scheda compatta usata nella pagina dei preferiti. */
?>
<article class="dashboard-movie-card">
    <a class="dashboard-movie-card__poster-link" href="/movie.php?id=<?= $movieCard->getId() ?>">
        <img class="dashboard-movie-card__poster" src="<?= h(poster_src($movieCard->getPosterUrl())) ?>" alt="Locandina di <?= h($movieCard->getTitle()) ?>" loading="lazy">
    </a>
    <div class="dashboard-movie-card__content">
        <p class="dashboard-movie-card__eyebrow"><?= h($movieCard->getReleaseYear()) ?> · <?= h($movieCard->getGenre() ?: 'Film') ?></p>
        <h3 class="dashboard-movie-card__title"><a href="/movie.php?id=<?= $movieCard->getId() ?>"><?= h($movieCard->getTitle()) ?></a></h3>
        <p class="dashboard-movie-card__director"><?= h($movieCard->getDirectorName()) ?></p>
        <p class="dashboard-movie-card__description"><?= h($movieCard->getDescription()) ?></p>
        <div class="dashboard-movie-card__actions">
            <a class="dashboard-button" href="/movie.php?id=<?= $movieCard->getId() ?>">Open film</a>
            <form action="/actions/toggle_favorite.php" method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="movie_id" value="<?= $movieCard->getId() ?>">
                <input type="hidden" name="return_to" value="/favorites.php">
                <button class="dashboard-button dashboard-button--quiet" type="submit">Remove favorite</button>
            </form>
        </div>
    </div>
</article>
