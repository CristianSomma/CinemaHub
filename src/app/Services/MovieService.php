<?php
declare(strict_types=1);

namespace CinemaHub\Services;

use CinemaHub\Models\Movie;
use CinemaHub\Repositories\DirectorRepository;
use CinemaHub\Repositories\MovieRepository;
use CinemaHub\Support\Validator;

/** Applica le regole di validazione prima di salvare un film nel catalogo. */
final class MovieService
{
    /** Percorso dell'ultima locandina caricata durante questa richiesta. */
    private ?string $lastUploadedPosterPath = null;

    public function __construct(
        private MovieRepository $movieRepository,
        private DirectorRepository $directorRepository,
        private PosterUploader $posterUploader
    ) {
    }

    /**
     * Restituisce il percorso della locandina caricata nell'operazione corrente.
     * Serve al chiamante per completare la pulizia dopo il commit o un rollback.
     */
    public function getLastUploadedPosterPath(): ?string
    {
        return $this->lastUploadedPosterPath;
    }

    /** Elimina la nuova locandina se il salvataggio complessivo viene annullato. */
    public function cleanupLastUploadedPoster(): void
    {
        $this->posterUploader->delete($this->lastUploadedPosterPath);
        $this->lastUploadedPosterPath = null;
    }

    /** Inserisce un nuovo film e gestisce l'eventuale caricamento della locandina. */
    public function create(Movie $movie, ?array $uploadedPoster): bool
    {
        $this->validate($movie);
        $posterPath = $this->posterUploader->upload($uploadedPoster);
        $this->lastUploadedPosterPath = $posterPath;
        $movieToSave = new Movie(
            null,
            $movie->getTitle(),
            $movie->getDirectorId(),
            $movie->getReleaseYear(),
            $movie->getDurationMinutes(),
            $movie->getUsaRating(),
            $movie->getItalianRating(),
            $movie->getDescription(),
            $posterPath
        );

        try {
            if (!$this->movieRepository->create($movieToSave)) {
                throw new \RuntimeException('Impossibile inserire il film nel catalogo.');
            }
            return true;
        } catch (\Throwable $exception) {
            $this->cleanupLastUploadedPoster();
            throw $exception;
        }
    }

    /** Aggiorna un film conservando la locandina precedente se non ne viene caricata una nuova. */
    public function update(Movie $movie, ?array $uploadedPoster): bool
    {
        if ($movie->getId() === null) {
            throw new \InvalidArgumentException('Identificativo del film mancante.');
        }

        $this->validate($movie);
        $existingMovie = $this->movieRepository->findById($movie->getId());
        if ($existingMovie === null) {
            throw new \InvalidArgumentException('Il film selezionato non esiste più.');
        }

        $newPosterPath = $this->posterUploader->upload($uploadedPoster);
        $this->lastUploadedPosterPath = $newPosterPath;
        $posterPath = $newPosterPath ?? $existingMovie->getPosterPath();
        $movieToSave = new Movie(
            $movie->getId(),
            $movie->getTitle(),
            $movie->getDirectorId(),
            $movie->getReleaseYear(),
            $movie->getDurationMinutes(),
            $movie->getUsaRating(),
            $movie->getItalianRating(),
            $movie->getDescription(),
            $posterPath
        );

        try {
            if (!$this->movieRepository->update($movieToSave)) {
                throw new \RuntimeException('Impossibile aggiornare il film.');
            }
            // La vecchia locandina viene eliminata dall'action solo dopo il commit.
            return true;
        } catch (\Throwable $exception) {
            $this->cleanupLastUploadedPoster();
            throw $exception;
        }
    }

    /** Centralizza le regole condivise da creazione e modifica. */
    private function validate(Movie $movie): void
    {
        if (trim($movie->getTitle()) === '') {
            throw new \InvalidArgumentException('Il titolo del film è obbligatorio.');
        }
        if (mb_strlen($movie->getTitle(), 'UTF-8') > 255) {
            throw new \InvalidArgumentException('Il titolo non può superare 255 caratteri.');
        }
        if ($movie->getReleaseYear() < 1850 || $movie->getReleaseYear() > (int) date('Y')) {
            throw new \InvalidArgumentException('L’anno di uscita non è valido.');
        }
        if ($movie->getDurationMinutes() < 1 || $movie->getDurationMinutes() > 65535) {
            throw new \InvalidArgumentException('La durata del film non è valida.');
        }
        if (!$this->directorRepository->existsById($movie->getDirectorId())) {
            throw new \InvalidArgumentException('Il regista selezionato non esiste.');
        }
        if ($movie->getUsaRating() !== null && !Validator::isUsaRatingValid($movie->getUsaRating())) {
            throw new \InvalidArgumentException('La classificazione USA non è valida.');
        }
        if ($movie->getItalianRating() !== null && !Validator::isItalianRatingValid($movie->getItalianRating())) {
            throw new \InvalidArgumentException('La classificazione italiana non è valida.');
        }
        if ($movie->getDescription() !== null && mb_strlen($movie->getDescription(), 'UTF-8') > 5000) {
            throw new \InvalidArgumentException('La trama non può superare 5000 caratteri.');
        }
    }
}
