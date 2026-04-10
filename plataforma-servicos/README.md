# ServiçosJá - Plataforma de Serviços Domésticos para Condomínios

Plataforma web de intermediação de serviços domésticos com foco em **reputação hiperlocal**, conectando moradores (clientes) a profissionais (faxineiras, jardineiros, piscineiros, etc.).

## Tecnologias Utilizadas

| Camada | Tecnologia |
|--------|-----------|
| **Front-end** | HTML5, CSS3, Bootstrap 5, JavaScript (Fetch API) |
| **Back-end** | PHP (estruturado em MVC) |
| **Banco de dados** | MySQL (PDO com prepared statements) |
| **Comunicação** | JSON (API REST) |
| **PWA** | manifest.json + Service Worker |

## Estrutura de Pastas (MVC)

```
plataforma-servicos/
├── api/                          # Endpoints da API REST (Controllers)
│   ├── cadastro.php              # POST - Cadastro de usuário
│   ├── login.php                 # POST - Autenticação
│   ├── logout.php                # POST - Encerrar sessão
│   ├── buscar_profissionais.php  # GET  - Busca com filtros
│   ├── avaliar.php               # POST - Avaliar profissional
│   └── agendar.php               # GET/POST - Agendamentos
├── config/                       # Configurações
│   ├── database.php              # Conexão PDO (Singleton)
│   └── session.php               # Gerenciamento de sessão
├── models/                       # Models (acesso ao banco)
│   ├── Usuario.php               # CRUD de usuários
│   ├── Profissional.php          # Perfis e busca
│   ├── Avaliacao.php             # Sistema de reputação
│   └── Agendamento.php           # Solicitações de serviço
├── views/ (HTML pages)
│   ├── index.html                # Login / Cadastro
│   ├── dashboard-cliente.html    # Painel do morador
│   ├── dashboard-profissional.html # Painel do profissional
│   ├── busca.html                # Busca com filtros
│   ├── perfil-profissional.html  # Perfil + avaliação + agendamento
│   └── meus-agendamentos.html    # Lista de agendamentos
├── assets/
│   ├── css/style.css             # Estilos personalizados
│   ├── js/app.js                 # Funções JavaScript globais
│   └── images/                   # Ícones PWA
├── sql/
│   └── database.sql              # Script de criação do banco
├── manifest.json                 # Manifesto PWA
├── sw.js                         # Service Worker
└── README.md
```

## Como Rodar (XAMPP)

### 1. Instalar o XAMPP
Baixe e instale o [XAMPP](https://www.apachefriends.org/) (inclui Apache + MySQL + PHP).

### 2. Copiar os arquivos
Copie a pasta `plataforma-servicos` para dentro de `C:\xampp\htdocs\` (Windows) ou `/opt/lampp/htdocs/` (Linux).

### 3. Iniciar os serviços
Abra o XAMPP Control Panel e inicie:
- **Apache** (servidor web)
- **MySQL** (banco de dados)

### 4. Criar o banco de dados
1. Acesse o phpMyAdmin: `http://localhost/phpmyadmin`
2. Clique em **"Importar"**
3. Selecione o arquivo `sql/database.sql`
4. Clique em **"Executar"**

Isso criará o banco `plataforma_servicos` com todas as tabelas e dados de teste.

### 5. Acessar a plataforma
Abra no navegador: `http://localhost/plataforma-servicos/`

### Contas de Teste
| Tipo | Email | Senha |
|------|-------|-------|
| Cliente | maria@email.com | 123456 |
| Cliente | pedro@email.com | 123456 |
| Profissional | joao@email.com | 123456 |
| Profissional | ana@email.com | 123456 |
| Profissional | carlos@email.com | 123456 |

## Funcionalidades

### 1. Sistema de Usuários
- Cadastro com validação (email, senha mín. 6 caracteres)
- Login com autenticação por sessão PHP
- Dois tipos: **Cliente** (morador) e **Profissional**
- Senhas armazenadas com `password_hash()` (bcrypt)

### 2. Perfil do Profissional
- Nome, descrição, foto (iniciais), tipo de serviço
- Localização (condomínio/região)
- Status de disponibilidade
- Anos de experiência
- Avaliações recebidas com médias detalhadas

### 3. Busca e Filtros
- Filtrar por **tipo de serviço** (faxina, jardinagem, piscina, etc.)
- Filtrar por **localização** (condomínio)
- Filtrar por **avaliação mínima** (3+, 4+, 4.5+)
- Cards Bootstrap responsivos com informações resumidas

### 4. Sistema de Reputação
- Avaliação com 3 critérios: Pontualidade, Qualidade, Postura
- Notas de 1 a 5 estrelas (clicáveis)
- Cálculo automático de média geral
- Comentários opcionais
- Exibição no perfil e nos cards de busca

### 5. Agendamento
- Cliente solicita serviço com data, hora e descrição
- Profissional pode aceitar ou recusar
- Status: pendente → aceito/recusado → concluído
- Após conclusão, cliente pode avaliar

### 6. PWA
- `manifest.json` com ícones e configuração
- Service Worker com cache de recursos estáticos
- Funcionamento offline básico para páginas estáticas
- Layout 100% responsivo (mobile-first)

## Segurança

- **SQL Injection**: Prevenido com PDO prepared statements
- **Senhas**: Hash bcrypt via `password_hash()` / `password_verify()`
- **Sessão**: Autenticação via sessão PHP server-side
- **Validação**: Campos obrigatórios validados no front e back-end
- **CORS**: Headers configurados para API REST

## API REST - Endpoints

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| POST | `/api/cadastro.php` | Cadastrar novo usuário |
| POST | `/api/login.php` | Autenticar usuário |
| POST | `/api/logout.php` | Encerrar sessão |
| GET | `/api/buscar_profissionais.php` | Listar/buscar profissionais |
| GET | `/api/buscar_profissionais.php?id=X` | Perfil completo + avaliações |
| POST | `/api/avaliar.php` | Avaliar um profissional |
| GET | `/api/agendar.php` | Listar agendamentos do usuário |
| POST | `/api/agendar.php` | Criar ou atualizar agendamento |

## Banco de Dados

### Diagrama de Tabelas

```
usuarios (1) ──── (N) profissionais
    │                      │
    │                      │
    (N)                    (N)
avaliacoes              agendamentos
    │                      │
    (1)                    (1)
usuarios (cliente)     usuarios (cliente)
```

### Tabelas
- **usuarios**: id, nome, email, senha, tipo, foto, telefone
- **profissionais**: id, usuario_id (FK), descricao, servico, localizacao, disponibilidade, experiencia_anos
- **avaliacoes**: id, cliente_id (FK), profissional_id (FK), nota_pontualidade, nota_qualidade, nota_postura, comentario
- **agendamentos**: id, cliente_id (FK), profissional_id (FK), data_servico, hora_servico, descricao_servico, status
