<?php
declare(strict_types=1);

function walker_config(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    return $config;
}

function walker_db_hosts(array $config): array
{
    $hosts = [];
    $candidates = [$config['db_host'] ?? 'localhost', $config['db_host_fallback'] ?? ''];
    foreach ($candidates as $candidate) {
        if (!is_string($candidate)) {
            continue;
        }
        foreach (explode(',', $candidate) as $host) {
            $host = trim($host);
            if ($host !== '' && !in_array($host, $hosts, true)) {
                $hosts[] = $host;
            }
        }
    }
    return $hosts;
}

function walker_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = walker_config();
    $lastError = null;

    foreach (walker_db_hosts($config) as $host) {
        $dsn = sprintf(
            'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
            $host,
            $config['db_port'],
            $config['db_name']
        );

        try {
            $candidate = new PDO($dsn, $config['db_user'], $config['db_pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            walker_ensure_schema($candidate);
            $pdo = $candidate;
            return $pdo;
        } catch (PDOException $e) {
            $lastError = $e;
            error_log('[walker] Fallo de conexión MySQL con host ' . $host . ': ' . $e->getMessage());
        }
    }

    throw $lastError ?: new PDOException('No hay hosts de base de datos configurados.');
}

function walker_ensure_schema(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `walker_scores` (
            `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
            `nickname` VARCHAR(8) NOT NULL,
            `level` TINYINT UNSIGNED NOT NULL,
            `time_ms` INT UNSIGNED NOT NULL,
            `completed_at` DATETIME NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (`id`),
            KEY `idx_walker_scores_level_time` (`level`, `time_ms`),
            KEY `idx_walker_scores_nickname` (`nickname`),
            KEY `idx_walker_scores_nickname_level` (`nickname`, `level`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );
}
