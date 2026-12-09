<?php
/** Componente condiviso per mostrare un film nelle griglie del catalogo. */
$moviePoster = poster_src($movieCard->getPosterUrl());
$movieGenre = $movieCard->getGenre() !== '' ? $movieCard->getGenre() : 'Film';
?>
<li>
    <article class="movie-card">
        <img class="movie-card__img" src="<?= h($moviePoster) ?>" width="560" height="720" alt="Locandina di <?= h($movieCard->getTitle()) ?>" loading="lazy">
        <div class="movie-card__shade" aria-hidden="true"></div>
        <span class="movie-card__tag"><?= h($movieGenre) ?></span>
        <div class="movie-card__content">
            <p class="movie-card__kicker"><?= h($movieCard->getReleaseYear()) ?> · <?= h($movieCard->getDirectorName()) ?></p>
            <h3 class="movie-card__title"><a class="movie-card__link" href="/movie.php?id=<?= $movieCard->getId() ?>"><?= h($movieCard->getTitle()) ?></a></h3>
            <div class="movie-card__more">
                <div class="movie-card__inner">
                    <p class="movie-card__text"><?= h($movieCard->getDescription()) ?></p>
                    <p class="movie-card__facts"><span><?= h(format_runtime($movieCard->getDuration())) ?></span><span><?= number_format($movieCard->getAverageRating(), 1) ?>/5 · <?= $movieCard->getReviewCount() ?> reviews</span></p>
                </div>
            </div>
        </div>
    </article>
</li>
