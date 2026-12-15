<?php

require_once __DIR__ . '/../../includes/auth.php';

// This endpoint returns JSON.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

try {

    // Check database connectivity.
    $pdo = db();
    $pdo->query('SELECT 1');

    http_response_code(200);

    echo json_encode([
        'ok' => true,
        'service' => 'apna-bazaar',
        'database' => 'connected'
    ]);

} catch (Throwable $e) {

    // Log technical details privately.
    error_log('Apna Bazaar health check failed: ' . $e->getMessage());

    http_response_code(500);

    echo json_encode([
        'ok' => false,
        'service' => 'apna-bazaar',
        'database' => 'disconnected'
    ]);
}
