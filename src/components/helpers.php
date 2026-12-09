<?php
declare(strict_types=1);

use CinemaHub\Support\SessionManager;

/** Converte i valori in testo HTML sicuro, evitando l'iniezione di markup. */
function h(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Genera il token CSRF associato alla sessione corrente. */
function csrf_token(): string
{
    if (!isset($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/** Restituisce il campo nascosto da inserire nei form che modificano dati. */
function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . h(csrf_token()) . '">';
}

/** Interrompe le richieste POST che non possiedono il token CSRF della sessione. */
function verify_csrf_token(): void
{
    $submittedToken = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    if (!is_string($submittedToken) || !is_string($sessionToken)
        || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
        http_response_code(419);
        exit('Richiesta scaduta o non valida. Torna alla pagina precedente e riprova.');
    }
}

/** Richiede un utente autenticato, reindirizzando al login in caso contrario. */
function require_login(): void
{
    if (!SessionManager::isAuthenticated()) {
        SessionManager::setFlashMessage('error', 'Accedi per continuare.');
        header('Location: /login.php');
        exit;
    }
}

/** Richiede il ruolo ADMIN per accedere alle funzioni di gestione del catalogo. */
function require_admin(): void
{
    require_login();
    if (SessionManager::getRole() !== 'ADMIN') {
        http_response_code(403);
        exit('Non hai i permessi per accedere a questa pagina.');
    }
}

/** Mostra i messaggi temporanei impostati dagli endpoint. */
function render_flash_messages(): void
{
    $success = SessionManager::pullFlashMessage('success');
    $error = SessionManager::pullFlashMessage('error');

    if ($success !== null) {
        echo '<div class="ch-flash ch-flash--success" role="status">' . h($success) . '</div>';
    }
    if ($error !== null) {
        echo '<div class="ch-flash ch-flash--error" role="alert">' . h($error) . '</div>';
    }
}

/** Converte il percorso relativo della locandina in un URL pubblico sicuro. */
function poster_src(?string $posterPath): string
{
    if ($posterPath === null || trim($posterPath) === '') {
        return '/assets/images/poster-placeholder.svg';
    }

    if (preg_match('~^https?://~i', $posterPath) === 1) {
        return $posterPath;
    }

    return '/' . ltrim($posterPath, '/');
}

/** Crea una descrizione breve dei dati del film per le schede grafiche. */
function format_runtime(int $minutes): string
{
    $hours = intdiv($minutes, 60);
    $remainingMinutes = $minutes % 60;
    return $hours > 0 ? sprintf('%dh %02dm', $hours, $remainingMinutes) : $remainingMinutes . ' min';
}

/** Restituisce il nome visualizzato dell'utente senza esporre dati non necessari. */
function display_user_name(array $row): string
{
    $fullName = trim((string) ($row['first_name'] ?? '') . ' ' . (string) ($row['last_name'] ?? ''));
    return $fullName !== '' ? $fullName : (string) ($row['username'] ?? 'Utente');
}

/** Limita i reindirizzamenti automatici a percorsi interni al sito. */
function safe_return_path(mixed $candidate, string $fallback = '/'): string
{
    if (
        !is_string($candidate)
        || $candidate === ''
        || $candidate[0] !== '/'
        || str_starts_with($candidate, '//')
        || str_contains($candidate, '\\')
        || preg_match('/[\r\n\x00]/', $candidate) === 1
    ) {
        return $fallback;
    }

    // Accetta solo URL relativi al sito: niente host o schemi esterni.
    $parts = parse_url($candidate);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host'])) {
        return $fallback;
    }

    return $candidate;
}
