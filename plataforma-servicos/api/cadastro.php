<?php
/**
 * ============================================================
 * API: Cadastro de Usuário
 * ============================================================
 * Endpoint: POST /api/cadastro.php
 * 
 * Recebe dados JSON e cria um novo usuário no sistema.
 * Se o tipo for 'profissional', também cria o perfil profissional.
 * 
 * Campos obrigatórios: nome, email, senha, tipo
 * Campos opcionais: telefone, descricao, servico, localizacao
 * ============================================================
 */

// Headers para API REST
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Trata requisições OPTIONS (CORS preflight)
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Aceita apenas POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['sucesso' => false, 'mensagem' => 'Método não permitido.']);
    exit;
}

require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/Profissional.php';

// Lê os dados JSON do corpo da requisição
$dados = json_decode(file_get_contents('php://input'), true);

// Validação dos campos obrigatórios
$camposObrigatorios = ['nome', 'email', 'senha', 'tipo'];
foreach ($camposObrigatorios as $campo) {
    if (empty($dados[$campo])) {
        echo json_encode([
            'sucesso' => false,
            'mensagem' => "O campo '{$campo}' é obrigatório."
        ]);
        exit;
    }
}

// Validação do tipo de usuário
if (!in_array($dados['tipo'], ['cliente', 'profissional'])) {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => "Tipo deve ser 'cliente' ou 'profissional'."
    ]);
    exit;
}

// Validação do email
if (!filter_var($dados['email'], FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'Email inválido.'
    ]);
    exit;
}

// Validação da senha (mínimo 6 caracteres)
if (strlen($dados['senha']) < 6) {
    echo json_encode([
        'sucesso' => false,
        'mensagem' => 'A senha deve ter pelo menos 6 caracteres.'
    ]);
    exit;
}

// Cria o usuário
$usuario = new Usuario();
$resultado = $usuario->cadastrar(
    $dados['nome'],
    $dados['email'],
    $dados['senha'],
    $dados['tipo'],
    $dados['telefone'] ?? null
);

// Se for profissional e o cadastro foi bem-sucedido, cria o perfil
if ($resultado['sucesso'] && $dados['tipo'] === 'profissional') {
    // Valida campos do profissional
    if (empty($dados['servico']) || empty($dados['localizacao'])) {
        echo json_encode([
            'sucesso' => true,
            'mensagem' => 'Usuário criado. Complete seu perfil profissional.'
        ]);
        exit;
    }

    $profissional = new Profissional();
    $perfilResult = $profissional->criarPerfil(
        $resultado['usuario_id'],
        $dados['descricao'] ?? '',
        $dados['servico'],
        $dados['localizacao'],
        $dados['disponibilidade'] ?? 'Disponível',
        $dados['experiencia_anos'] ?? 0
    );

    $resultado['perfil'] = $perfilResult;
}

echo json_encode($resultado);
