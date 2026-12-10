<?php
declare(strict_types=1);

require __DIR__ . '/core.php';

// ── Sesión ────────────────────────────────────────────────────────────────
$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

session_name('rpt_admin');
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/admin',
    'secure'   => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('X-Robots-Tag: noindex, nofollow');
header('Cache-Control: no-store');

// Errores no controlados del panel: mensaje claro en vez de una página en blanco
set_exception_handler(static function (Throwable $e): void {
    error_log('[admin] ' . $e);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=utf-8');
    }
    echo $e instanceof DbNoDisponible
        ? 'No se pudo conectar con la base de datos. Revisa las variables DB_* del servidor.'
        : 'Ha ocurrido un error inesperado. Revisa los logs del contenedor en Coolify.';
});

function flash(string $msg, string $type = 'ok'): void
{
    $_SESSION['flash'] = ['msg' => $msg, 'type' => $type];
}

function take_flash(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// ── CSRF ──────────────────────────────────────────────────────────────────
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function check_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('El formulario ha caducado. Vuelve atrás, recarga la página e inténtalo de nuevo.');
    }
}

// ── Autenticación ─────────────────────────────────────────────────────────
function is_logged_in(): bool
{
    return !empty($_SESSION['admin']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        redirect('/admin/login.php');
    }
}

// ── Tags ──────────────────────────────────────────────────────────────────
/** Convierte "accesibilidad, WCAG, ley" en una lista sin duplicados. */
function parse_tags(string $csv): array
{
    $out = [];
    foreach (explode(',', $csv) as $name) {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        $slug = slugify($name);
        if ($name !== '' && $slug !== '' && !isset($out[$slug])) {
            $out[$slug] = mb_substr($name, 0, 60);
        }
    }
    return $out;
}

/** Sustituye los tags del artículo, creando los que no existan. */
function sync_tags(int $articuloId, string $csv): void
{
    q('DELETE FROM articulo_tag WHERE articulo_id = ?', [$articuloId]);
    foreach (parse_tags($csv) as $slug => $name) {
        q('INSERT INTO tags (nombre, slug) VALUES (?, ?) ON DUPLICATE KEY UPDATE id = LAST_INSERT_ID(id)', [$name, $slug]);
        $tagId = (int) db()->insert_id;
        q('INSERT IGNORE INTO articulo_tag (articulo_id, tag_id) VALUES (?, ?)', [$articuloId, $tagId]);
    }
}
