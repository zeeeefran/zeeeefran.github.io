<?php
/**
 * ============================================================
 * MODEL: Usuario
 * ============================================================
 * Responsável por todas as operações de banco de dados
 * relacionadas aos usuários (clientes e profissionais).
 * 
 * Métodos principais:
 * - cadastrar(): Cria novo usuário com senha hasheada
 * - login(): Autentica usuário por email e senha
 * - buscarPorId(): Busca usuário pelo ID
 * ============================================================
 */

require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Cadastra um novo usuário no sistema
     * 
     * @param string $nome Nome completo
     * @param string $email Email (único)
     * @param string $senha Senha em texto puro (será hasheada)
     * @param string $tipo 'cliente' ou 'profissional'
     * @param string|null $telefone Telefone opcional
     * @return array Resultado da operação
     */
    public function cadastrar($nome, $email, $senha, $tipo, $telefone = null) {
        // Verifica se o email já está cadastrado
        $stmt = $this->db->prepare("SELECT id FROM usuarios WHERE email = :email");
        $stmt->execute([':email' => $email]);

        if ($stmt->fetch()) {
            return [
                'sucesso' => false,
                'mensagem' => 'Este email já está cadastrado.'
            ];
        }

        // Hash da senha usando bcrypt (segurança contra ataques de força bruta)
        $senhaHash = password_hash($senha, PASSWORD_BCRYPT);

        $stmt = $this->db->prepare(
            "INSERT INTO usuarios (nome, email, senha, tipo, telefone)
             VALUES (:nome, :email, :senha, :tipo, :telefone)"
        );

        $resultado = $stmt->execute([
            ':nome' => $nome,
            ':email' => $email,
            ':senha' => $senhaHash,
            ':tipo' => $tipo,
            ':telefone' => $telefone
        ]);

        if ($resultado) {
            return [
                'sucesso' => true,
                'mensagem' => 'Cadastro realizado com sucesso!',
                'usuario_id' => $this->db->lastInsertId()
            ];
        }

        return [
            'sucesso' => false,
            'mensagem' => 'Erro ao cadastrar usuário.'
        ];
    }

    /**
     * Autentica um usuário por email e senha
     * 
     * Usa password_verify() para comparar a senha fornecida
     * com o hash armazenado no banco.
     * 
     * @param string $email
     * @param string $senha
     * @return array Dados do usuário ou mensagem de erro
     */
    public function login($email, $senha) {
        $stmt = $this->db->prepare(
            "SELECT id, nome, email, senha, tipo, foto, telefone
             FROM usuarios WHERE email = :email"
        );
        $stmt->execute([':email' => $email]);
        $usuario = $stmt->fetch();

        if ($usuario && password_verify($senha, $usuario['senha'])) {
            // Remove a senha do retorno por segurança
            unset($usuario['senha']);
            return [
                'sucesso' => true,
                'mensagem' => 'Login realizado com sucesso!',
                'usuario' => $usuario
            ];
        }

        return [
            'sucesso' => false,
            'mensagem' => 'Email ou senha incorretos.'
        ];
    }

    /**
     * Busca um usuário pelo ID
     * 
     * @param int $id
     * @return array|null
     */
    public function buscarPorId($id) {
        $stmt = $this->db->prepare(
            "SELECT id, nome, email, tipo, foto, telefone, criado_em
             FROM usuarios WHERE id = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Atualiza dados do perfil do usuário
     * 
     * @param int $id
     * @param array $dados
     * @return bool
     */
    public function atualizarPerfil($id, $dados) {
        $campos = [];
        $valores = [':id' => $id];

        if (isset($dados['nome'])) {
            $campos[] = "nome = :nome";
            $valores[':nome'] = $dados['nome'];
        }
        if (isset($dados['telefone'])) {
            $campos[] = "telefone = :telefone";
            $valores[':telefone'] = $dados['telefone'];
        }
        if (isset($dados['foto'])) {
            $campos[] = "foto = :foto";
            $valores[':foto'] = $dados['foto'];
        }

        if (empty($campos)) return false;

        $sql = "UPDATE usuarios SET " . implode(', ', $campos) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($valores);
    }
}
