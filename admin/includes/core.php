<?php
/*
 * Núcleo sin sesión: configuración, base de datos y utilidades.
 * Lo usan el panel (/admin), el servidor de imágenes (/media.php) y, en el futuro, el blog público.
 */
declare(strict_types=1);

date_default_timezone_set('Europe/Madrid');
require __DIR__ . '/config.php';
// ── Base de datos ─────────────────────────────────────────────────────────
/** Se lanza cuando no hay conexión con MySQL: cada página decide cómo mostrarlo. */
final class DbNoDisponible extends RuntimeException
{
}

function db(): mysqli
{
    static $link = null;
    if ($link === null) {
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        try {
            $link = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
            mysqli_set_charset($link, 'utf8mb4');
        } catch (mysqli_sql_exception $e) {
            error_log('[web] Error de conexión MySQL: ' . $e->getMessage());
            throw new DbNoDisponible('No se pudo conectar con la base de datos.', 0, $e);
        }
    }
    return $link;
}

/** Ejecuta una consulta preparada y devuelve el statement. */
function q(string $sql, array $params = []): mysqli_stmt
{
    $stmt = db()->prepare($sql);
    // PHP 8.1+: execute() acepta los parámetros directamente (null → NULL)
    $stmt->execute($params ? array_map(
        static fn($v) => $v === null ? null : (string) $v,
        array_values($params)
    ) : null);
    return $stmt;
}

/** Devuelve todas las filas como arrays asociativos. */
function q_all(string $sql, array $params = []): array
{
    return q($sql, $params)->get_result()->fetch_all(MYSQLI_ASSOC);
}

/** Devuelve la primera fila o null. */
function q_one(string $sql, array $params = []): ?array
{
    $row = q($sql, $params)->get_result()->fetch_assoc();
    return $row ?: null;
}

// ── Utilidades ────────────────────────────────────────────────────────────
function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function slugify(string $text): string
{
    $map = [
        'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'Á' => 'a', 'À' => 'a', 'Ä' => 'a', 'Â' => 'a',
        'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e', 'É' => 'e', 'È' => 'e', 'Ë' => 'e', 'Ê' => 'e',
        'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i', 'Í' => 'i', 'Ì' => 'i', 'Ï' => 'i', 'Î' => 'i',
        'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'Ó' => 'o', 'Ò' => 'o', 'Ö' => 'o', 'Ô' => 'o',
        'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u', 'Ú' => 'u', 'Ù' => 'u', 'Ü' => 'u', 'Û' => 'u',
        'ñ' => 'n', 'Ñ' => 'n', 'ç' => 'c', 'Ç' => 'c',
    ];
    $text = strtolower(strtr(trim($text), $map));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim((string) $text, '-');
}

/** Slug único en la tabla indicada (añade -2, -3… si ya existe). */
function unique_slug(string $table, string $base, int $exceptId = 0): string
{
    if (!in_array($table, ['articulos', 'categorias', 'tags'], true)) {
        throw new InvalidArgumentException('Tabla no permitida');
    }
    $base = $base !== '' ? $base : 'sin-titulo';
    $slug = $base;
    for ($i = 2; q_one("SELECT id FROM $table WHERE slug = ? AND id <> ?", [$slug, $exceptId]); $i++) {
        $slug = $base . '-' . $i;
    }
    return $slug;
}

/** Solo admite rutas internas (/…) o URLs http(s). Devuelve '' si no es segura. */
function url_segura(string $url): string
{
    $url = trim($url);
    if ($url === '' || preg_match('#^(https?://|/(?!/)|\#|mailto:)#i', $url) !== 1) {
        return '';
    }
    return $url;
}
