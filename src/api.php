<?php
/**
 * API de eventos.
 *   POST /api.php   {"tipo":"compra","datos":{"producto":"ABR-001","cantidad":2}}
 *   GET  /api.php   estado de la cola
 */
require_once __DIR__ . '/cola.php';

header('Content-Type: application/json; charset=utf-8');

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        echo json_encode(estado_cola() + ['tenant' => TENANT, 'prioridades' => PRIORIDADES]);
        exit;
    }
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['error' => 'Use GET o POST']);
        exit;
    }

    $entrada = json_decode(file_get_contents('php://input'), true);
    if (!is_array($entrada)) {
        $entrada = $_POST;
    }
    $tipo = trim((string) ($entrada['tipo'] ?? ''));
    $datos = $entrada['datos'] ?? array_diff_key($entrada, ['tipo' => true]);

    $evento = publicar_evento($tipo, is_array($datos) ? $datos : []);
    http_response_code(202);
    echo json_encode(['aceptado' => true, 'evento' => $evento], JSON_UNESCAPED_UNICODE);
} catch (InvalidArgumentException $e) {
    http_response_code(400);
    echo json_encode(['error' => $e->getMessage(), 'tipos' => array_keys(PRIORIDADES)]);
} catch (Throwable $e) {
    http_response_code(503);
    echo json_encode(['error' => 'Cola no disponible: ' . $e->getMessage()]);
}
