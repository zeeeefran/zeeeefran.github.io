<?php
/**
 * ============================================================
 * API: Login
 * ============================================================
 * Endpoint: POST /api/login.php
 * 
 * Autentica o usuário e inicia uma sessão PHP.
 * Retorna os dados do usuário (sem a senha) em formato JSON.
 * 
 * Campos obrigatórios: email, senha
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

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Usuario.php';

$dados = json_decode(file_get_contents('php://input'), true);

// Validação
if (empty($dados['email']) || empty($dados['senha'])) {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Email e senha são obrigatórios.'
    ]);
    exit;
}

$usuario = new Usuario();
$resultado = $usuario->login($dados['email'], $dados['senha']);

// Se login bem-sucedido, salva dados na sessão
if ($resultado['sucesso']) {
    $_SESSION['usuario_id'] = $resultado['usuario']['id'];
    $_SESSION['usuario_nome'] = $resultado['usuario']['nome'];
    $_SESSION['usuario_email'] = $resultado['usuario']['email'];
    $_SESSION['usuario_tipo'] = $resultado['usuario']['tipo'];
}

echo json_encode($resultado);
