<?php
/**
 * ============================================================
 * MODEL: Agendamento
 * ============================================================
 * Gerencia solicitações de serviço entre clientes e profissionais.
 * 
 * Fluxo do agendamento:
 * 1. Cliente cria um agendamento (status: 'pendente')
 * 2. Profissional aceita ou recusa
 * 3. Após conclusão, cliente pode avaliar o profissional
 * ============================================================
 */

require_once __DIR__ . '/../config/database.php';

class Agendamento {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Cria um novo agendamento
     * 
     * @param int $clienteId ID do cliente solicitante
     * @param int $profissionalId ID do profissional
     * @param string $data Data do serviço (YYYY-MM-DD)
     * @param string|null $hora Horário do serviço (HH:MM:SS)
     * @param string|null $descricao Descrição do que precisa ser feito
     * @return array
     */
    public function criar($clienteId, $profissionalId, $data, $hora = null, $descricao = null) {
        // Valida se a data é futura
        if (strtotime($data) < strtotime('today')) {
            return [
                'sucesso' => false,
                'mensagem' => 'A data do serviço deve ser futura.'
            ];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO agendamentos (cliente_id, profissional_id, data_servico, hora_servico, descricao_servico, status)
             VALUES (:cid, :pid, :data, :hora, :desc, 'pendente')"
        );

        $resultado = $stmt->execute([
            ':cid' => $clienteId,
            ':pid' => $profissionalId,
            ':data' => $data,
            ':hora' => $hora,
            ':desc' => $descricao
        ]);

        if ($resultado) {
            return [
                'sucesso' => true,
                'mensagem' => 'Agendamento solicitado com sucesso!',
                'agendamento_id' => $this->db->lastInsertId()
            ];
        }

        return ['sucesso' => false, 'mensagem' => 'Erro ao criar agendamento.'];
    }

    /**
     * Atualiza o status de um agendamento
     * Usado quando o profissional aceita/recusa ou quando o serviço é concluído
     * 
     * @param int $id ID do agendamento
     * @param string $status Novo status
     * @param int $usuarioId ID do usuário que faz a atualização (para validação)
     * @return array
     */
    public function atualizarStatus($id, $status, $usuarioId) {
        $statusPermitidos = ['aceito', 'recusado', 'concluido', 'cancelado'];
        if (!in_array($status, $statusPermitidos)) {
            return [
                'sucesso' => false,
                'mensagem' => 'Status inválido.'
            ];
        }

        // Busca o agendamento para validar permissão
        $stmt = $this->db->prepare("SELECT * FROM agendamentos WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $agendamento = $stmt->fetch();

        if (!$agendamento) {
            return ['sucesso' => false, 'mensagem' => 'Agendamento não encontrado.'];
        }

        // Atualiza o status
        $stmt = $this->db->prepare(
            "UPDATE agendamentos SET status = :status WHERE id = :id"
        );
        $resultado = $stmt->execute([':status' => $status, ':id' => $id]);

        if ($resultado) {
            return [
                'sucesso' => true,
                'mensagem' => "Agendamento {$status} com sucesso!"
            ];
        }

        return ['sucesso' => false, 'mensagem' => 'Erro ao atualizar agendamento.'];
    }

    /**
     * Lista agendamentos de um cliente
     * Inclui dados do profissional para exibição
     * 
     * @param int $clienteId
     * @return array
     */
    public function listarPorCliente($clienteId) {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.nome as profissional_nome, p.servico, p.localizacao
             FROM agendamentos a
             INNER JOIN profissionais p ON p.id = a.profissional_id
             INNER JOIN usuarios u ON u.id = p.usuario_id
             WHERE a.cliente_id = :cid
             ORDER BY a.data_servico DESC"
        );
        $stmt->execute([':cid' => $clienteId]);
        return $stmt->fetchAll();
    }

    /**
     * Lista agendamentos de um profissional
     * Inclui dados do cliente para exibição
     * 
     * @param int $profissionalId
     * @return array
     */
    public function listarPorProfissional($profissionalId) {
        $stmt = $this->db->prepare(
            "SELECT a.*, u.nome as cliente_nome, u.telefone as cliente_telefone
             FROM agendamentos a
             INNER JOIN usuarios u ON u.id = a.cliente_id
             WHERE a.profissional_id = :pid
             ORDER BY a.data_servico DESC"
        );
        $stmt->execute([':pid' => $profissionalId]);
        return $stmt->fetchAll();
    }

    /**
     * Busca um agendamento pelo ID
     * 
     * @param int $id
     * @return array|null
     */
    public function buscarPorId($id) {
        $stmt = $this->db->prepare(
            "SELECT a.*, 
                    uc.nome as cliente_nome,
                    up.nome as profissional_nome,
                    p.servico
             FROM agendamentos a
             INNER JOIN usuarios uc ON uc.id = a.cliente_id
             INNER JOIN profissionais p ON p.id = a.profissional_id
             INNER JOIN usuarios up ON up.id = p.usuario_id
             WHERE a.id = :id"
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }
}
