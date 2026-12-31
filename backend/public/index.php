<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

try {
    $settings = [];
    $configPath = dirname(__DIR__, 3) . '/private/config.php';
    if ((!getenv('BINGO_APP_PATH') || !getenv('BINGO_DB_PATH') || !getenv('BINGO_CORS_ORIGINS'))
        && basename(__DIR__) === 'api' && basename(dirname(__DIR__)) === 'bingo'
        && file_exists($configPath)) {
        $documentRoot = realpath((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''));
        $resolvedConfig = realpath($configPath);
        if ($documentRoot === false || $resolvedConfig === false
            || $resolvedConfig === $documentRoot
            || str_starts_with($resolvedConfig, rtrim($documentRoot, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR)) {
            throw new RuntimeException('Die Konfiguration muss außerhalb des Webroots liegen.');
        }
        $settings = require $resolvedConfig;
        if (!is_array($settings)) {
            throw new RuntimeException('Die Konfiguration muss ein Array zurückgeben.');
        }
    }
    foreach (['app_path', 'db_path', 'cors_origins'] as $key) {
        if (isset($settings[$key]) && !is_string($settings[$key])) {
            throw new RuntimeException('Ungültiger Konfigurationswert.');
        }
    }
    $appPath = (string) (getenv('BINGO_APP_PATH') ?: ($settings['app_path'] ?? dirname(__DIR__)));
    $databasePath = (string) (getenv('BINGO_DB_PATH') ?: ($settings['db_path'] ?? ''));
    $corsOrigins = (string) (getenv('BINGO_CORS_ORIGINS') ?: ($settings['cors_origins'] ?? ''));
    require_once rtrim($appPath, DIRECTORY_SEPARATOR) . '/src/Game.php';
} catch (Throwable $exception) {
    error_log('Bingo-API: Konfigurationsfehler (' . get_class($exception) . ')');
    http_response_code(500);
    echo json_encode(['error' => 'Interner Serverfehler.']);
    exit;
}

$origins = array_filter(array_map('trim', explode(',', $corsOrigins)));
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if ($origin !== '') {
    if (!in_array($origin, $origins, true)) {
        http_response_code(403);
        echo json_encode(['error' => 'Diese Herkunft ist nicht erlaubt.']);
        exit;
    }
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Vary: Origin');
    header('Access-Control-Allow-Headers: Content-Type');
    header('Access-Control-Allow-Methods: POST, OPTIONS');
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(204);
    exit;
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST, OPTIONS');
    echo json_encode(['error' => 'Nur POST ist erlaubt.']);
    exit;
}

try {
    if ($databasePath === '') {
        throw new RuntimeException('BINGO_DB_PATH ist nicht konfiguriert.');
    }
    $game = new BingoGame($databasePath);
    $clientAddress = $_SERVER['REMOTE_ADDR'] ?? '';
    $inputStream = fopen('php://input', 'rb');
    $body = $inputStream === false ? false : stream_get_contents($inputStream, 4097);
    if ($body === false) {
        $game->rateLimit($clientAddress, 'invalid');
        throw new ApiError('Die Anfrage konnte nicht gelesen werden.');
    }
    if (strlen($body) > 4096) {
        $game->rateLimit($clientAddress, 'invalid');
        throw new ApiError('Die Anfrage ist zu groß.', 413);
    }
    try {
        $input = json_decode($body, true, 16, JSON_THROW_ON_ERROR);
    } catch (JsonException $exception) {
        $game->rateLimit($clientAddress, 'invalid');
        throw $exception;
    }
    if (!is_array($input)) {
        $game->rateLimit($clientAddress, 'invalid');
        throw new ApiError('Ungültige JSON-Anfrage.');
    }
    $action = $input['action'] ?? '';
    $gameId = is_string($input['game_id'] ?? null) ? strtoupper(trim($input['game_id'])) : '';
    $token = is_string($input['token'] ?? null) ? $input['token'] : '';
    $game->rateLimit(
        $clientAddress,
        is_string($action) ? $action : 'invalid',
        $gameId,
        $token
    );

    $result = match ($action) {
        'create' => $game->create(),
        'join' => $game->join(
            $gameId,
            is_string($input['name'] ?? null) ? $input['name'] : '',
            is_string($input['token'] ?? null) ? $input['token'] : null
        ),
        'state' => $game->state($gameId, $token),
        'start' => $game->start($gameId, $token),
        'draw' => $game->draw($gameId, $token),
        'mark' => $game->mark(
            $gameId,
            $token,
            filter_var($input['number'] ?? null, FILTER_VALIDATE_INT) ?: 0,
            ($input['marked'] ?? true) === true
        ),
        'bingo' => $game->bingo($gameId, $token),
        'new_round' => $game->newRound($gameId, $token),
        'end_round' => $game->endRound($gameId, $token),
        default => throw new ApiError('Unbekannte Aktion.'),
    };
    echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
} catch (ApiError $exception) {
    http_response_code($exception->httpStatus);
    echo json_encode(['error' => $exception->getMessage()], JSON_UNESCAPED_UNICODE);
} catch (JsonException) {
    http_response_code(400);
    echo json_encode(['error' => 'Ungültige JSON-Anfrage.']);
} catch (Throwable $exception) {
    error_log('Bingo-API: interner Fehler (' . get_class($exception) . ')');
    http_response_code(500);
    echo json_encode(['error' => 'Interner Serverfehler.']);
}
