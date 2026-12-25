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

function walker_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $config = walker_config();
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        $config['db_host'],
        $config['db_port'],
        $config['db_name']
    );

    $pdo = new PDO($dsn, $config['db_user'], $config['db_pass'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);

    walker_ensure_schema($pdo);
    return $pdo;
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
