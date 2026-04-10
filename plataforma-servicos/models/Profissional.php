<?php
/**
 * ============================================================
 * MODEL: Profissional
 * ============================================================
 * Gerencia dados do perfil profissional, incluindo busca
 * com filtros e cálculo de reputação (média de avaliações).
 * ============================================================
 */

require_once __DIR__ . '/../config/database.php';

class Profissional {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    /**
     * Cria um perfil profissional vinculado a um usuário
     * 
     * @param int $usuarioId ID do usuário
     * @param string $descricao Descrição dos serviços
     * @param string $servico Tipo de serviço
     * @param string $localizacao Condomínio/região
     * @param string $disponibilidade Status
     * @param int $experienciaAnos Anos de experiência
     * @return array
     */
    public function criarPerfil($usuarioId, $descricao, $servico, $localizacao, $disponibilidade = 'Disponível', $experienciaAnos = 0) {
        // Verifica se já existe um perfil para este usuário
        $stmt = $this->db->prepare("SELECT id FROM profissionais WHERE usuario_id = :uid");
        $stmt->execute([':uid' => $usuarioId]);

        if ($stmt->fetch()) {
            return [
                'sucesso' => false,
                'mensagem' => 'Já existe um perfil profissional para este usuário.'
            ];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO profissionais (usuario_id, descricao, servico, localizacao, disponibilidade, experiencia_anos)
             VALUES (:uid, :desc, :serv, :loc, :disp, :exp)"
        );

        $resultado = $stmt->execute([
            ':uid' => $usuarioId,
            ':desc' => $descricao,
            ':serv' => $servico,
            ':loc' => $localizacao,
            ':disp' => $disponibilidade,
            ':exp' => $experienciaAnos
        ]);

        if ($resultado) {
            return [
                'sucesso' => true,
                'mensagem' => 'Perfil profissional criado com sucesso!',
                'profissional_id' => $this->db->lastInsertId()
            ];
        }

        return ['sucesso' => false, 'mensagem' => 'Erro ao criar perfil.'];
    }

    /**
     * Busca profissionais com filtros opcionais
     * 
     * Filtros disponíveis:
     * - servico: tipo de serviço (faxina, jardinagem, etc.)
     * - localizacao: condomínio ou região
     * - avaliacao_min: nota mínima de reputação
     * 
     * Retorna dados do profissional junto com a média de avaliações
     * calculada automaticamente via subquery.
     * 
     * @param array $filtros
     * @return array Lista de profissionais
     */
    public function buscar($filtros = []) {
        $where = [];
        $params = [];

        // Monta cláusulas WHERE dinamicamente
        if (!empty($filtros['servico'])) {
            $where[] = "p.servico LIKE :servico";
            $params[':servico'] = '%' . $filtros['servico'] . '%';
        }

        if (!empty($filtros['localizacao'])) {
            $where[] = "p.localizacao LIKE :localizacao";
            $params[':localizacao'] = '%' . $filtros['localizacao'] . '%';
        }

        $whereClause = '';
        if (!empty($where)) {
            $whereClause = 'WHERE ' . implode(' AND ', $where);
        }

        // Query principal com subquery para calcular média de avaliações
        $sql = "
            SELECT 
                p.id,
                p.usuario_id,
                u.nome,
                u.foto,
                u.telefone,
                p.descricao,
                p.servico,
                p.localizacao,
                p.disponibilidade,
                p.experiencia_anos,
                COALESCE(
                    (SELECT ROUND(AVG((a.nota_pontualidade + a.nota_qualidade + a.nota_postura) / 3), 1)
                     FROM avaliacoes a WHERE a.profissional_id = p.id),
                    0
                ) as media_avaliacao,
                COALESCE(
                    (SELECT COUNT(*) FROM avaliacoes a WHERE a.profissional_id = p.id),
                    0
                ) as total_avaliacoes
            FROM profissionais p
            INNER JOIN usuarios u ON u.id = p.usuario_id
            {$whereClause}
            ORDER BY media_avaliacao DESC, total_avaliacoes DESC
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $profissionais = $stmt->fetchAll();

        // Filtra por avaliação mínima (pós-query pois usa alias)
        if (!empty($filtros['avaliacao_min'])) {
            $min = floatval($filtros['avaliacao_min']);
            $profissionais = array_filter($profissionais, function($p) use ($min) {
                return $p['media_avaliacao'] >= $min;
            });
            $profissionais = array_values($profissionais);
        }

        return $profissionais;
    }

    /**
     * Busca perfil completo de um profissional pelo ID
     * Inclui dados do usuário, avaliações e média de notas.
     * 
     * @param int $id ID do profissional
     * @return array|null
     */
    public function buscarPorId($id) {
        $sql = "
            SELECT 
                p.id,
                p.usuario_id,
                u.nome,
                u.email,
                u.foto,
                u.telefone,
                p.descricao,
                p.servico,
                p.localizacao,
                p.disponibilidade,
                p.experiencia_anos,
                COALESCE(
                    (SELECT ROUND(AVG((a.nota_pontualidade + a.nota_qualidade + a.nota_postura) / 3), 1)
                     FROM avaliacoes a WHERE a.profissional_id = p.id),
                    0
                ) as media_avaliacao,
                COALESCE(
                    (SELECT COUNT(*) FROM avaliacoes a WHERE a.profissional_id = p.id),
                    0
                ) as total_avaliacoes
            FROM profissionais p
            INNER JOIN usuarios u ON u.id = p.usuario_id
            WHERE p.id = :id
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':id' => $id]);
        return $stmt->fetch();
    }

    /**
     * Busca o perfil profissional pelo ID do usuário
     * 
     * @param int $usuarioId
     * @return array|null
     */
    public function buscarPorUsuarioId($usuarioId) {
        $sql = "
            SELECT 
                p.*,
                COALESCE(
                    (SELECT ROUND(AVG((a.nota_pontualidade + a.nota_qualidade + a.nota_postura) / 3), 1)
                     FROM avaliacoes a WHERE a.profissional_id = p.id),
                    0
                ) as media_avaliacao,
                COALESCE(
                    (SELECT COUNT(*) FROM avaliacoes a WHERE a.profissional_id = p.id),
                    0
                ) as total_avaliacoes
            FROM profissionais p
            WHERE p.usuario_id = :uid
        ";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $usuarioId]);
        return $stmt->fetch();
    }

    /**
     * Atualiza dados do perfil profissional
     * 
     * @param int $id
     * @param array $dados
     * @return bool
     */
    public function atualizarPerfil($id, $dados) {
        $campos = [];
        $valores = [':id' => $id];

        $camposPermitidos = ['descricao', 'servico', 'localizacao', 'disponibilidade', 'experiencia_anos'];

        foreach ($camposPermitidos as $campo) {
            if (isset($dados[$campo])) {
                $campos[] = "{$campo} = :{$campo}";
                $valores[":{$campo}"] = $dados[$campo];
            }
        }

        if (empty($campos)) return false;

        $sql = "UPDATE profissionais SET " . implode(', ', $campos) . " WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($valores);
    }
}
