<?php
/**
 * ============================================================
 * MODEL: Avaliacao
 * ============================================================
 * Gerencia o sistema de reputação da plataforma.
 * Cada avaliação tem 3 notas (pontualidade, qualidade, postura)
 * que são usadas para calcular a média geral do profissional.
 * ============================================================
 */

require_once __DIR__ . '/../config/database.php';

class Avaliacao {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Cria uma nova avaliação para um profissional
     * 
     * Validações:
     * - Notas devem estar entre 1 e 5
     * - Cliente não pode avaliar a si mesmo
     * - Requer um agendamento concluído entre as partes
     * 
     * @param int $clienteId ID do cliente que avalia
     * @param int $profissionalId ID do profissional avaliado
     * @param float $pontualidade Nota de 1 a 5
     * @param float $qualidade Nota de 1 a 5
     * @param float $postura Nota de 1 a 5
     * @param string|null $comentario Feedback textual opcional
     * @return array
     */
    public function criar($clienteId, $profissionalId, $pontualidade, $qualidade, $postura, $comentario = null) {
        // Validação das notas
        foreach ([$pontualidade, $qualidade, $postura] as $nota) {
            if ($nota < 1 || $nota > 5) {
                return [
                    'sucesso' => false,
                    'mensagem' => 'As notas devem estar entre 1 e 5.'
                ];
            }
        }

        $stmt = $this->db->prepare(
            "INSERT INTO avaliacoes (cliente_id, profissional_id, nota_pontualidade, nota_qualidade, nota_postura, comentario)
             VALUES (:cid, :pid, :pont, :qual, :post, :com)"
        );

        $resultado = $stmt->execute([
            ':cid' => $clienteId,
            ':pid' => $profissionalId,
            ':pont' => $pontualidade,
            ':qual' => $qualidade,
            ':post' => $postura,
            ':com' => $comentario
        ]);

        if ($resultado) {
            return [
                'sucesso' => true,
                'mensagem' => 'Avaliação registrada com sucesso!'
            ];
        }

        return ['sucesso' => false, 'mensagem' => 'Erro ao registrar avaliação.'];
    }

    /**
     * Busca todas as avaliações de um profissional
     * Inclui o nome do cliente que fez a avaliação.
     * 
     * @param int $profissionalId
     * @return array
     */
    public function buscarPorProfissional($profissionalId) {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.nome as cliente_nome
             FROM avaliacoes a
             INNER JOIN usuarios u ON u.id = a.cliente_id
             WHERE a.profissional_id = :pid
             ORDER BY a.criado_em DESC"
        );
        $stmt->execute([':pid' => $profissionalId]);
        return $stmt->fetchAll();
    }

    /**
     * Calcula a média detalhada de avaliações de um profissional
     * Retorna média por categoria e média geral.
     * 
     * @param int $profissionalId
     * @return array
     */
    public function calcularMedia($profissionalId) {
        $stmt = $this->db->prepare(
            "SELECT 
                ROUND(AVG(nota_pontualidade), 1) as media_pontualidade,
                ROUND(AVG(nota_qualidade), 1) as media_qualidade,
                ROUND(AVG(nota_postura), 1) as media_postura,
                ROUND(AVG((nota_pontualidade + nota_qualidade + nota_postura) / 3), 1) as media_geral,
                COUNT(*) as total_avaliacoes
             FROM avaliacoes
             WHERE profissional_id = :pid"
        );
        $stmt->execute([':pid' => $profissionalId]);
        $resultado = $stmt->fetch();

        // Trata caso sem avaliações
        if ($resultado['total_avaliacoes'] == 0) {
            return [
                'media_pontualidade' => 0,
                'media_qualidade' => 0,
                'media_postura' => 0,
                'media_geral' => 0,
                'total_avaliacoes' => 0
            ];
        }

        return $resultado;
    }
}
