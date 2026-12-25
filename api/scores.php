<?php
declare(strict_types=1);

/*
 * API de puntuaciones de Walker.
 *
 * GET  api/scores.php?action=status
 * GET  api/scores.php?action=leaderboard&type=general
 * GET  api/scores.php?action=leaderboard&type=levels
 * GET  api/scores.php?action=leaderboard&type=level&level=1
 * POST api/scores.php  { nickname, level, time_ms, completed_at }
 *
 * La tabla `walker_scores` se crea automáticamente en la primera petición
 * (ver api/db.php y schema.sql).
 */

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}

require __DIR__ . '/db.php';

function walker_respond(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function walker_clean_nickname($value): ?string
{
    if (!is_string($value)) {
        return null;
    }
    $nickname = strtoupper(trim($value));
    if (!preg_match('/^[A-Z0-9]{4,8}$/', $nickname)) {
        return null;
    }
    return $nickname;
}

function walker_utc_iso(?string $mysqlDatetime): ?string
{
    if (!$mysqlDatetime) {
        return null;
    }
    $date = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $mysqlDatetime, new DateTimeZone('UTC'));
    if (!$date) {
        return $mysqlDatetime;
    }
    return $date->format('Y-m-d\TH:i:s\Z');
}

function walker_int_or_null($value)
{
    if (is_int($value)) {
        return $value;
    }
    if (is_string($value) && preg_match('/^\d+$/', $value)) {
        return (int) $value;
    }
    return null;
}

const WALKER_MAX_TIME_MS = 86400000; // 24 horas
const WALKER_LEADERBOARD_LIMIT = 10; // mejores tiempos por tabla / nivel

try {
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $action = isset($_GET['action']) ? (string) $_GET['action'] : 'leaderboard';

        if ($action === 'status') {
            $pdo = walker_db();
            $count = (int) $pdo->query('SELECT COUNT(*) FROM walker_scores')->fetchColumn();
            walker_respond(200, [
                'ok' => true,
                'db' => true,
                'table' => 'walker_scores',
                'entries' => $count,
            ]);
        }

        if ($action !== 'leaderboard') {
            walker_respond(400, ['ok' => false, 'error' => 'Acción no válida.']);
        }

        $type = isset($_GET['type']) ? (string) $_GET['type'] : 'general';
        $pdo = walker_db();

        if ($type === 'level') {
            $level = walker_int_or_null($_GET['level'] ?? null);
            if ($level === null || $level < 1 || $level > 10) {
                walker_respond(400, ['ok' => false, 'error' => 'Nivel no válido (1-10).']);
            }

            $stmt = $pdo->prepare(
                'SELECT nickname,
                        MIN(time_ms) AS best_ms,
                        COUNT(*) AS attempts,
                        MAX(completed_at) AS last_at
                 FROM walker_scores
                 WHERE level = :level
                 GROUP BY nickname
                 ORDER BY best_ms ASC, last_at ASC, nickname ASC
                 LIMIT 10'
            );
            $stmt->execute([':level' => $level]);

            $rows = [];
            $rank = 1;
            foreach ($stmt->fetchAll() as $row) {
                $rows[] = [
                    'rank' => $rank++,
                    'nickname' => (string) $row['nickname'],
                    'best_ms' => (int) $row['best_ms'],
                    'attempts' => (int) $row['attempts'],
                    'last_at' => walker_utc_iso($row['last_at']),
                ];
            }

            walker_respond(200, [
                'ok' => true,
                'type' => 'level',
                'level' => $level,
                'rows' => $rows,
            ]);
        }

        if ($type === 'levels') {
            $stmt = $pdo->query(
                'SELECT level,
                        nickname,
                        MIN(time_ms) AS best_ms,
                        COUNT(*) AS attempts,
                        MAX(completed_at) AS last_at
                 FROM walker_scores
                 GROUP BY level, nickname
                 ORDER BY level ASC, best_ms ASC, last_at ASC, nickname ASC'
            );

            $levels = [];
            for ($levelId = 1; $levelId <= 10; $levelId++) {
                $levels[(string) $levelId] = [];
            }
            foreach ($stmt->fetchAll() as $row) {
                $levelId = (int) $row['level'];
                if ($levelId < 1 || $levelId > 10) {
                    continue;
                }
                $key = (string) $levelId;
                if (count($levels[$key]) >= WALKER_LEADERBOARD_LIMIT) {
                    continue;
                }
                $levels[$key][] = [
                    'rank' => count($levels[$key]) + 1,
                    'nickname' => (string) $row['nickname'],
                    'best_ms' => (int) $row['best_ms'],
                    'attempts' => (int) $row['attempts'],
                    'last_at' => walker_utc_iso($row['last_at']),
                ];
            }

            walker_respond(200, [
                'ok' => true,
                'type' => 'levels',
                'levels' => $levels,
            ]);
        }

        if ($type === 'general') {
            $stmt = $pdo->query(
                'SELECT nickname,
                        COUNT(*) AS levels_done,
                        SUM(best_ms) AS total_ms,
                        SUM(attempts) AS attempts,
                        MAX(last_at) AS last_at
                 FROM (
                     SELECT nickname,
                            level,
                            MIN(time_ms) AS best_ms,
                            COUNT(*) AS attempts,
                            MAX(completed_at) AS last_at
                     FROM walker_scores
                     GROUP BY nickname, level
                 ) AS per_level
                 GROUP BY nickname
                 ORDER BY levels_done DESC, total_ms ASC, last_at ASC, nickname ASC
                 LIMIT 10'
            );

            $rows = [];
            $rank = 1;
            foreach ($stmt->fetchAll() as $row) {
                $rows[] = [
                    'rank' => $rank++,
                    'nickname' => (string) $row['nickname'],
                    'levels_done' => (int) $row['levels_done'],
                    'total_ms' => (int) $row['total_ms'],
                    'attempts' => (int) $row['attempts'],
                    'last_at' => walker_utc_iso($row['last_at']),
                ];
            }

            walker_respond(200, [
                'ok' => true,
                'type' => 'general',
                'rows' => $rows,
            ]);
        }

        walker_respond(400, ['ok' => false, 'error' => 'Tipo de tabla no válido.']);
    }

    if ($method === 'POST') {
        $rawBody = file_get_contents('php://input');
        $body = json_decode((string) $rawBody, true);
        if (!is_array($body)) {
            walker_respond(400, ['ok' => false, 'error' => 'JSON no válido.']);
        }

        $nickname = walker_clean_nickname($body['nickname'] ?? null);
        if ($nickname === null) {
            walker_respond(422, ['ok' => false, 'error' => 'El nickname debe tener entre 4 y 8 caracteres alfanuméricos (A-Z, 0-9).']);
        }

        $level = walker_int_or_null($body['level'] ?? null);
        if ($level === null || $level < 1 || $level > 10) {
            walker_respond(422, ['ok' => false, 'error' => 'Nivel no válido (1-10).']);
        }

        $timeMs = walker_int_or_null($body['time_ms'] ?? null);
        if ($timeMs === null || $timeMs < 1 || $timeMs > WALKER_MAX_TIME_MS) {
            walker_respond(422, ['ok' => false, 'error' => 'Tiempo no válido.']);
        }

        $utc = new DateTimeZone('UTC');
        $now = new DateTimeImmutable('now', $utc);
        $completedAtInput = $body['completed_at'] ?? null;
        try {
            if (is_string($completedAtInput) && trim($completedAtInput) !== '') {
                $completedAt = (new DateTimeImmutable($completedAtInput))->setTimezone($utc);
            } else {
                $completedAt = $now;
            }
        } catch (Throwable $e) {
            walker_respond(422, ['ok' => false, 'error' => 'Fecha no válida.']);
        }

        // Evita marcas con fecha futura por relojes desajustados.
        if ($completedAt->getTimestamp() > $now->getTimestamp() + 300) {
            $completedAt = $now;
        }

        $completedSql = $completedAt->format('Y-m-d H:i:s');
        $pdo = walker_db();
        $stmt = $pdo->prepare(
            'INSERT INTO walker_scores (nickname, level, time_ms, completed_at)
             VALUES (:nickname, :level, :time_ms, :completed_at)'
        );
        $stmt->execute([
            ':nickname' => $nickname,
            ':level' => $level,
            ':time_ms' => $timeMs,
            ':completed_at' => $completedSql,
        ]);

        walker_respond(201, [
            'ok' => true,
            'id' => (int) $pdo->lastInsertId(),
            'entry' => [
                'nickname' => $nickname,
                'level' => $level,
                'time_ms' => $timeMs,
                'completed_at' => walker_utc_iso($completedSql),
            ],
        ]);
    }

    walker_respond(405, ['ok' => false, 'error' => 'Método no permitido.']);
} catch (PDOException $e) {
    error_log('[walker] Error de base de datos: ' . $e->getMessage());
    walker_respond(503, ['ok' => false, 'error' => 'Base de datos no disponible.']);
} catch (Throwable $e) {
    error_log('[walker] Error interno: ' . $e->getMessage());
    walker_respond(500, ['ok' => false, 'error' => 'Error interno del servidor.']);
}
