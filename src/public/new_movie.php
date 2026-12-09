<?php
declare(strict_types=1);

require_once __DIR__ . '/../bootstrap.php';

// La vecchia pagina è stata sostituita dal pannello di gestione integrato.
header('Location: /manage-movies.php');
exit;
