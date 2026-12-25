<?php
declare(strict_types=1);

/*
 * Configuración de la base de datos de Walker.
 *
 * En el hosting (cPanel / cpl114.main-hosting.eu) se intenta primero la
 * conexión local ("localhost") y, si falla, se prueban los hosts de respaldo
 * (127.0.0.1 y el host del servidor). Se pueden definir las variables de
 * entorno WALKER_DB_HOST / WALKER_DB_HOST_FALLBACK para sobrescribirlos.
 */
$env = static function (string $key, string $default): string {
    $value = getenv($key);
    return $value === false ? $default : $value;
};

return [
    'db_host' => $env('WALKER_DB_HOST', 'localhost'),
    'db_host_fallback' => $env('WALKER_DB_HOST_FALLBACK', '127.0.0.1,cpl114.main-hosting.eu'),
    'db_port' => (int) $env('WALKER_DB_PORT', '3306'),
    'db_name' => $env('WALKER_DB_NAME', 'hecsoftw_walker'),
    'db_user' => $env('WALKER_DB_USER', 'hecsoftw_walker'),
    'db_pass' => $env('WALKER_DB_PASS', 'qyd.@Qy5Hj'),
];
