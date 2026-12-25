-- ============================================================================
-- Walker · Sistema de puntuaciones
-- Base de datos: hecsoftw_walker
-- ============================================================================
--
-- Cada fila representa un nivel superado por un jugador:
--   nickname     : 4 a 8 caracteres alfanuméricos A-Z, 0-9 (se guarda en mayúsculas)
--   level        : territorio superado (1-10)
--   time_ms      : tiempo empleado en superar el nivel, en milisegundos
--   completed_at : fecha-hora UTC de la superación del nivel
--   created_at   : fecha-hora UTC de inserción en la base de datos
--
-- La API (api/scores.php) crea esta tabla automáticamente con
-- CREATE TABLE IF NOT EXISTS en la primera petición. Este archivo permite
-- crearla manualmente desde phpMyAdmin o con el cliente MySQL.
-- ============================================================================

CREATE TABLE IF NOT EXISTS `walker_scores` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Consulta: tabla de puntuación por nivel (top 10 mejores tiempos por jugador)
-- Sustituir :level por el número de nivel (1-10).
-- ----------------------------------------------------------------------------
-- SELECT nickname,
--        MIN(time_ms) AS best_ms,
--        COUNT(*) AS attempts,
--        MAX(completed_at) AS last_at
-- FROM walker_scores
-- WHERE level = :level
-- GROUP BY nickname
-- ORDER BY best_ms ASC, last_at ASC, nickname ASC
-- LIMIT 10;

-- ----------------------------------------------------------------------------
-- Consulta: tabla general (suma de mejores tiempos por nivel).
-- Ordena por niveles completados (desc) y tiempo total (asc).
-- ----------------------------------------------------------------------------
-- SELECT nickname,
--        COUNT(*) AS levels_done,
--        SUM(best_ms) AS total_ms,
--        SUM(attempts) AS attempts,
--        MAX(last_at) AS last_at
-- FROM (
--   SELECT nickname,
--          level,
--          MIN(time_ms) AS best_ms,
--          COUNT(*) AS attempts,
--          MAX(completed_at) AS last_at
--   FROM walker_scores
--   GROUP BY nickname, level
-- ) AS per_level
-- GROUP BY nickname
-- ORDER BY levels_done DESC, total_ms ASC, last_at ASC, nickname ASC
-- LIMIT 10;
