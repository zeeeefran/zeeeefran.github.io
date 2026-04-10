<?php
/**
 * ============================================================
 * API: Logout
 * ============================================================
 * Endpoint: POST /api/logout.php
 * 
 * Encerra a sessão do usuário.
 * ============================================================
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/session.php';

// Destrói a sessão
session_destroy();

echo json_encode([
    'sucesso' => true,
    'mensagem' => 'Logout realizado com sucesso.'
]);
