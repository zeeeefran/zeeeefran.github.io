<?php
/**
 * ============================================================
 * API: Buscar Profissionais
 * ============================================================
 * Endpoint: GET /api/buscar_profissionais.php
 * 
 * Busca profissionais com filtros opcionais via query string.
 * 
 * Parâmetros GET:
 * - servico: Filtrar por tipo de serviço
 * - localizacao: Filtrar por condomínio/região
 * - avaliacao_min: Filtrar por nota mínima
 * - id: Buscar um profissional específico pelo ID
 * ============================================================
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

require_once __DIR__ . '/../models/Profissional.php';
require_once __DIR__ . '/../models/Avaliacao.php';

$profissionalModel = new Profissional();

// Se um ID específico foi fornecido, busca o perfil completo
if (!empty($_GET['id'])) {
    $profissional = $profissionalModel->buscarPorId(intval($_GET['id']));

    if ($profissional) {
        // Busca avaliações detalhadas
        $avaliacaoModel = new Avaliacao();
        $profissional['avaliacoes'] = $avaliacaoModel->buscarPorProfissional($profissional['id']);
        $profissional['medias'] = $avaliacaoModel->calcularMedia($profissional['id']);

        echo json_encode([
            'sucesso' => true,
            'profissional' => $profissional
        ]);
    } else {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Profissional não encontrado.'
        ]);
    }
    exit;
}

// Busca com filtros
$filtros = [
    'servico' => $_GET['servico'] ?? '',
    'localizacao' => $_GET['localizacao'] ?? '',
    'avaliacao_min' => $_GET['avaliacao_min'] ?? ''
];

$profissionais = $profissionalModel->buscar($filtros);

echo json_encode([
    'sucesso' => true,
    'total' => count($profissionais),
    'profissionais' => $profissionais
]);
