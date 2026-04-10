<?php
/**
 * ============================================================
 * CONFIGURAÇÃO DE SESSÃO
 * ============================================================
 * Gerencia a sessão do usuário para autenticação.
 * Deve ser incluído no início de cada página que precisa
 * verificar se o usuário está logado.
 * ============================================================
 */

// Inicia a sessão se ainda não estiver ativa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica se o usuário está autenticado
 * @return bool
 */
function isLoggedIn() {
    return isset($_SESSION['usuario_id']);
}

/**
 * Retorna os dados do usuário logado
 * @return array|null
 */
function getUsuarioLogado() {
    if (isLoggedIn()) {
        return [
            'id' => $_SESSION['usuario_id'],
            'nome' => $_SESSION['usuario_nome'],
            'email' => $_SESSION['usuario_email'],
            'tipo' => $_SESSION['usuario_tipo']
        ];
    }
    return null;
}

/**
 * Exige autenticação - redireciona para login se não estiver logado
 * Usado em páginas protegidas
 */
function requireLogin() {
    if (!isLoggedIn()) {
        header('Content-Type: application/json');
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Usuário não autenticado. Faça login.'
        ]);
        exit;
    }
}

/**
 * Exige que o usuário seja de um tipo específico
 * @param string $tipo - 'cliente' ou 'profissional'
 */
function requireTipo($tipo) {
    requireLogin();
    if ($_SESSION['usuario_tipo'] !== $tipo) {
        header('Content-Type: application/json');
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Acesso não autorizado para este tipo de usuário.'
        ]);
        exit;
    }
}
