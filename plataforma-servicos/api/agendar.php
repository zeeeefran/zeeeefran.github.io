<?php
/**
 * ============================================================
 * API: Agendamento de Serviço
 * ============================================================
 * Endpoint: POST /api/agendar.php
 * 
 * Permite que clientes solicitem serviços e profissionais
 * aceitem ou recusem os agendamentos.
 * 
 * Ações disponíveis:
 * - criar: Cliente solicita novo serviço
 * - atualizar_status: Profissional aceita/recusa
 * - listar: Lista agendamentos do usuário logado
 * 
 * Requer autenticação (sessão ativa).
 * ============================================================
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../models/Agendamento.php';
require_once __DIR__ . '/../models/Profissional.php';

// Verifica autenticação
requireLogin();

$agendamento = new Agendamento();

// GET - Lista agendamentos do usuário logado
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if ($_SESSION['usuario_tipo'] === 'cliente') {
        $lista = $agendamento->listarPorCliente($_SESSION['usuario_id']);
    } else {
        // Busca o ID do profissional pelo ID do usuário
        $profModel = new Profissional();
        $perfil = $profModel->buscarPorUsuarioId($_SESSION['usuario_id']);
        if ($perfil) {
            $lista = $agendamento->listarPorProfissional($perfil['id']);
        } else {
            $lista = [];
        }
    }

    echo json_encode([
        'sucesso' => true,
        'agendamentos' => $lista
    ]);
    exit;
}

// POST - Criar ou atualizar agendamento
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

$dados = json_decode(file_get_contents('php://input'), true);
$acao = $dados['acao'] ?? 'criar';

if ($acao === 'criar') {
    // Validação
    if (empty($dados['profissional_id']) || empty($dados['data'])) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Profissional e data são obrigatórios.'
        ]);
        exit;
    }

    $resultado = $agendamento->criar(
        $_SESSION['usuario_id'],
        intval($dados['profissional_id']),
        $dados['data'],
        $dados['hora'] ?? null,
        $dados['descricao'] ?? null
    );

    echo json_encode($resultado);

} elseif ($acao === 'atualizar_status') {
    if (empty($dados['agendamento_id']) || empty($dados['status'])) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'ID do agendamento e novo status são obrigatórios.'
        ]);
        exit;
    }

    $resultado = $agendamento->atualizarStatus(
        intval($dados['agendamento_id']),
        $dados['status'],
        $_SESSION['usuario_id']
    );

    echo json_encode($resultado);

} else {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Ação inválida.'
    ]);
}
