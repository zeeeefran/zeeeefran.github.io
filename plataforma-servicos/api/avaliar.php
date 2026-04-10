<?php
/**
 * ============================================================
 * API: Avaliar Profissional
 * ============================================================
 * Endpoint: POST /api/avaliar.php
 * 
 * Permite que um cliente avalie um profissional após
 * a conclusão de um serviço.
 * 
 * Campos obrigatórios: profissional_id, nota_pontualidade,
 *                      nota_qualidade, nota_postura
 * Campos opcionais: comentario
 * 
 * Requer autenticação (sessão ativa como 'cliente').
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
require_once __DIR__ . '/../models/Avaliacao.php';

// Verifica autenticação
requireLogin();

$dados = json_decode(file_get_contents('php://input'), true);

// Validação dos campos obrigatórios
$camposObrigatorios = ['profissional_id', 'nota_pontualidade', 'nota_qualidade', 'nota_postura'];
foreach ($camposObrigatorios as $campo) {
    if (!isset($dados[$campo])) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => "O campo '{$campo}' é obrigatório."
        ]);
        exit;
    }
}

$avaliacao = new Avaliacao();
$resultado = $avaliacao->criar(
    $_SESSION['usuario_id'],
    intval($dados['profissional_id']),
    floatval($dados['nota_pontualidade']),
    floatval($dados['nota_qualidade']),
    floatval($dados['nota_postura']),
    $dados['comentario'] ?? null
);

echo json_encode($resultado);
