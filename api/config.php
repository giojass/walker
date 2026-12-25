<?php
declare(strict_types=1);

/*
 * Configuración de la base de datos de Walker.
 *
 * En el hosting (cPanel / cpl114.main-hosting.eu) el sitio y MySQL viven en el
 * mismo servidor, por lo que el host de conexión para PHP es "localhost".
 * Si tu proveedor indica otro host, define la variable de entorno
 * WALKER_DB_HOST o cambia el valor de respaldo.
 */
$env = static function (string $key, string $default): string {
    $value = getenv($key);
    return $value === false ? $default : $value;
};

return [
    'db_host' => $env('WALKER_DB_HOST', 'localhost'),
    'db_port' => (int) $env('WALKER_DB_PORT', '3306'),
    'db_name' => $env('WALKER_DB_NAME', 'hecsoftw_walker'),
    'db_user' => $env('WALKER_DB_USER', 'hecsoftw_walker'),
    'db_pass' => $env('WALKER_DB_PASS', 'qyd.@Qy5Hj'),
];
