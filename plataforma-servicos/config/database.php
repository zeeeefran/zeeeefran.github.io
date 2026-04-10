<?php
/**
 * ============================================================
 * CONFIGURAÇÃO DO BANCO DE DADOS
 * ============================================================
 * Este arquivo centraliza a conexão com o MySQL usando PDO.
 * PDO oferece segurança contra SQL Injection via prepared statements.
 * 
 * Para usar com XAMPP:
 * - Host: localhost
 * - Usuário: root
 * - Senha: (vazia por padrão)
 * - Banco: plataforma_servicos
 * ============================================================
 */

// Configurações do banco de dados
define('DB_HOST', 'localhost');
define('DB_NAME', 'plataforma_servicos');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

/**
 * Classe Database
 * 
 * Implementa o padrão Singleton para garantir uma única conexão
 * com o banco de dados durante toda a execução do script.
 */
class Database {
    private static $instance = null;
    private $connection;

    /**
     * Construtor privado - cria a conexão PDO
     * Configurações de segurança:
     * - ERRMODE_EXCEPTION: lança exceções em caso de erro
     * - FETCH_ASSOC: retorna arrays associativos por padrão
     * - EMULATE_PREPARES false: usa prepared statements nativos
     */
    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Em produção, registre o erro em log ao invés de exibir
            die(json_encode([
                'sucesso' => false,
                'mensagem' => 'Erro na conexão com o banco de dados.'
            ]));
        }
    }

    /**
     * Retorna a instância única da conexão (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Retorna o objeto PDO para executar queries
     */
    public function getConnection() {
        return $this->connection;
    }

    // Impede clonagem do objeto
    private function __clone() {}
}
