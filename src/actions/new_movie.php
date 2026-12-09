<?php
declare(strict_types=1);

// Mantiene il vecchio endpoint senza lasciare attiva una seconda logica di inserimento.
require_once __DIR__ . '/../bootstrap.php';

http_response_code(410);
header('Location: /manage-movies.php');
exit;
