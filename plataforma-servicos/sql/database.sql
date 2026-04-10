-- ============================================================
-- PLATAFORMA DE SERVIÇOS DOMÉSTICOS PARA CONDOMÍNIOS
-- Script de criação do banco de dados MySQL
-- ============================================================
-- Este script cria todas as tabelas necessárias para o sistema
-- de intermediação de serviços domésticos com foco em reputação.
-- ============================================================

-- Criação do banco de dados
CREATE DATABASE IF NOT EXISTS plataforma_servicos
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE plataforma_servicos;

-- ============================================================
-- TABELA: usuarios
-- Armazena dados de autenticação e perfil básico.
-- O campo 'tipo' define se é 'cliente' (morador) ou 'profissional'.
-- ============================================================
CREATE TABLE IF NOT EXISTS usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    senha VARCHAR(255) NOT NULL,           -- Armazenada com password_hash()
    tipo ENUM('cliente', 'profissional') NOT NULL,
    foto VARCHAR(255) DEFAULT NULL,        -- Caminho da foto de perfil
    telefone VARCHAR(20) DEFAULT NULL,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- TABELA: profissionais
-- Dados específicos do perfil profissional.
-- Cada profissional está vinculado a um usuário (usuario_id).
-- ============================================================
CREATE TABLE IF NOT EXISTS profissionais (
    id INT AUTO_INCREMENT PRIMARY KEY,
    usuario_id INT NOT NULL,
    descricao TEXT,                         -- Descrição dos serviços oferecidos
    servico VARCHAR(100) NOT NULL,          -- Tipo: faxina, jardinagem, piscina, etc.
    localizacao VARCHAR(200) NOT NULL,      -- Condomínio ou região de atuação
    disponibilidade VARCHAR(100) DEFAULT 'Disponível',  -- Status de disponibilidade
    experiencia_anos INT DEFAULT 0,        -- Anos de experiência
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (usuario_id) REFERENCES usuarios(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABELA: avaliacoes
-- Sistema de reputação com notas em 3 dimensões:
-- pontualidade, qualidade do serviço e postura profissional.
-- ============================================================
CREATE TABLE IF NOT EXISTS avaliacoes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,               -- Quem avaliou (morador)
    profissional_id INT NOT NULL,          -- Quem foi avaliado
    nota_pontualidade DECIMAL(2,1) NOT NULL CHECK (nota_pontualidade BETWEEN 1 AND 5),
    nota_qualidade DECIMAL(2,1) NOT NULL CHECK (nota_qualidade BETWEEN 1 AND 5),
    nota_postura DECIMAL(2,1) NOT NULL CHECK (nota_postura BETWEEN 1 AND 5),
    comentario TEXT,                        -- Feedback opcional do cliente
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- TABELA: agendamentos
-- Controla solicitações de serviço entre clientes e profissionais.
-- Status possíveis: pendente, aceito, recusado, concluido, cancelado.
-- ============================================================
CREATE TABLE IF NOT EXISTS agendamentos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cliente_id INT NOT NULL,
    profissional_id INT NOT NULL,
    data_servico DATE NOT NULL,            -- Data desejada para o serviço
    hora_servico TIME DEFAULT NULL,        -- Horário desejado
    descricao_servico TEXT,                -- Descrição do que precisa ser feito
    status ENUM('pendente', 'aceito', 'recusado', 'concluido', 'cancelado')
        DEFAULT 'pendente',
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP,
    atualizado_em DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (cliente_id) REFERENCES usuarios(id) ON DELETE CASCADE,
    FOREIGN KEY (profissional_id) REFERENCES profissionais(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================
-- ÍNDICES para otimização de consultas
-- ============================================================
CREATE INDEX idx_profissionais_servico ON profissionais(servico);
CREATE INDEX idx_profissionais_localizacao ON profissionais(localizacao);
CREATE INDEX idx_avaliacoes_profissional ON avaliacoes(profissional_id);
CREATE INDEX idx_agendamentos_status ON agendamentos(status);
CREATE INDEX idx_agendamentos_data ON agendamentos(data_servico);

-- ============================================================
-- DADOS DE EXEMPLO (para testes)
-- ============================================================

-- Usuários de teste (senha: 123456 - hash gerado com password_hash)
INSERT INTO usuarios (nome, email, senha, tipo, telefone) VALUES
('Maria Silva', 'maria@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cliente', '(11) 99999-0001'),
('João Santos', 'joao@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'profissional', '(11) 99999-0002'),
('Ana Costa', 'ana@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'profissional', '(11) 99999-0003'),
('Carlos Oliveira', 'carlos@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'profissional', '(11) 99999-0004'),
('Pedro Lima', 'pedro@email.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'cliente', '(11) 99999-0005');

-- Perfis profissionais
INSERT INTO profissionais (usuario_id, descricao, servico, localizacao, disponibilidade, experiencia_anos) VALUES
(2, 'Faxineira experiente com mais de 10 anos de atuação em condomínios residenciais. Trabalho com produtos de qualidade e atenção aos detalhes.', 'Faxina', 'Condomínio Jardim das Flores', 'Disponível', 10),
(3, 'Jardineira profissional especializada em manutenção de jardins e áreas verdes condominiais. Podas, plantio e paisagismo.', 'Jardinagem', 'Condomínio Parque Verde', 'Disponível', 7),
(4, 'Piscineiro certificado com experiência em tratamento químico e manutenção de piscinas residenciais e condominiais.', 'Piscina', 'Condomínio Jardim das Flores', 'Disponível', 5);

-- Avaliações de exemplo
INSERT INTO avaliacoes (cliente_id, profissional_id, nota_pontualidade, nota_qualidade, nota_postura, comentario) VALUES
(1, 1, 5.0, 5.0, 5.0, 'Excelente profissional! Muito pontual e trabalho impecável.'),
(1, 2, 4.5, 4.0, 5.0, 'Ótima jardineira, fez um trabalho muito bonito no jardim.'),
(5, 1, 4.0, 5.0, 4.5, 'Muito boa, recomendo para qualquer tipo de faxina.'),
(5, 3, 5.0, 4.5, 5.0, 'Piscina ficou cristalina! Profissional muito educado.');

-- Agendamentos de exemplo
INSERT INTO agendamentos (cliente_id, profissional_id, data_servico, hora_servico, descricao_servico, status) VALUES
(1, 1, CURDATE() + INTERVAL 3 DAY, '09:00:00', 'Faxina completa no apartamento 301', 'aceito'),
(5, 2, CURDATE() + INTERVAL 5 DAY, '14:00:00', 'Manutenção do jardim da área comum', 'pendente');
