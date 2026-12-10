<?php
/*
 * Configuración del panel de administración.
 *
 * Los valores se leen, por orden, de:
 *   1. Variables de entorno (en producción: Coolify → Environment Variables)
 *   2. admin/includes/config.local.php (NO se versiona; ver config.local.example.php)
 *   3. Los valores por defecto de abajo
 *
 * Las credenciales de la base de datos no deben subirse nunca al repositorio,
 * que es público.
 */

$localFile = __DIR__ . '/config.local.php';
$local = is_file($localFile) ? (require $localFile) : [];

function config_value(array $local, string $key, string $default = ''): string
{
    $env = getenv($key);
    if ($env !== false && $env !== '') {
        return $env;
    }
    return isset($local[$key]) ? (string) $local[$key] : $default;
}

define('DB_HOST', config_value($local, 'DB_HOST', 'localhost'));
define('DB_PORT', (int) config_value($local, 'DB_PORT', '3306'));
define('DB_USER', config_value($local, 'DB_USER', ''));
define('DB_PASS', config_value($local, 'DB_PASS', ''));
define('DB_NAME', config_value($local, 'DB_NAME', 'red_para_todos'));

// Dirección pública de la web (para enlaces absolutos: canonical, og:image…)
define('SITE_URL', rtrim(config_value($local, 'SITE_URL', 'https://redparatodos.sga-itec.com'), '/'));

// Acceso provisional al panel. Cámbialo con ADMIN_USER / ADMIN_PASS en el servidor.
define('ADMIN_USER', config_value($local, 'ADMIN_USER', 'admin'));
define('ADMIN_PASS', config_value($local, 'ADMIN_PASS', '1234'));

unset($localFile, $local);
