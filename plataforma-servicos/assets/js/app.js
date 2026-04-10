/**
 * ============================================================
 * APP.JS - Módulo Principal da Aplicação
 * ============================================================
 * Contém funções utilitárias e configurações globais.
 * Usa fetch API para comunicação com o backend PHP.
 * ============================================================
 */

// URL base da API (ajustar conforme ambiente)
const API_BASE = './api';

/**
 * Função genérica para chamadas à API usando fetch
 * 
 * @param {string} endpoint - Caminho do endpoint (ex: 'login.php')
 * @param {string} method - Método HTTP (GET, POST)
 * @param {object|null} data - Dados a enviar no corpo (para POST)
 * @returns {Promise<object>} Resposta JSON do servidor
 */
async function apiCall(endpoint, method = 'GET', data = null) {
    const config = {
        method: method,
        headers: {
            'Content-Type': 'application/json'
        }
    };

    // Adiciona corpo JSON para requisições POST
    if (data && method === 'POST') {
        config.body = JSON.stringify(data);
    }

    try {
        const response = await fetch(`${API_BASE}/${endpoint}`, config);
        const resultado = await response.json();
        return resultado;
    } catch (erro) {
        console.error('Erro na API:', erro);
        return {
            sucesso: false,
            mensagem: 'Erro de conexão com o servidor.'
        };
    }
}

/**
 * Exibe uma notificação toast no canto superior direito
 * 
 * @param {string} mensagem - Texto da notificação
 * @param {string} tipo - 'sucesso', 'erro', 'info', 'aviso'
 */
function mostrarNotificacao(mensagem, tipo = 'info') {
    // Mapeia tipos para classes Bootstrap
    const classes = {
        sucesso: 'bg-success',
        erro: 'bg-danger',
        info: 'bg-primary',
        aviso: 'bg-warning'
    };

    // Cria o container de toasts se não existir
    let container = document.querySelector('.toast-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'toast-container';
        document.body.appendChild(container);
    }

    // Cria o toast
    const toast = document.createElement('div');
    toast.className = `toast show align-items-center text-white ${classes[tipo] || classes.info} border-0`;
    toast.setAttribute('role', 'alert');
    toast.innerHTML = `
        <div class="d-flex">
            <div class="toast-body">${mensagem}</div>
            <button type="button" class="btn-close btn-close-white me-2 m-auto" onclick="this.closest('.toast').remove()"></button>
        </div>
    `;

    container.appendChild(toast);

    // Remove automaticamente após 4 segundos
    setTimeout(() => {
        toast.classList.remove('show');
        setTimeout(() => toast.remove(), 300);
    }, 4000);
}

/**
 * Gera HTML de estrelas para exibição de avaliação
 * 
 * @param {number} nota - Nota de 0 a 5
 * @returns {string} HTML das estrelas
 */
function gerarEstrelas(nota) {
    let html = '';
    const notaArredondada = Math.round(nota * 2) / 2; // Arredonda para 0.5

    for (let i = 1; i <= 5; i++) {
        if (i <= notaArredondada) {
            html += '<span class="estrela ativa">&#9733;</span>';
        } else if (i - 0.5 === notaArredondada) {
            html += '<span class="estrela ativa">&#9733;</span>';
        } else {
            html += '<span class="estrela">&#9734;</span>';
        }
    }

    return html;
}

/**
 * Gera a inicial do nome para o avatar
 * 
 * @param {string} nome 
 * @returns {string} Primeira letra maiúscula
 */
function gerarIniciais(nome) {
    if (!nome) return '?';
    const partes = nome.trim().split(' ');
    if (partes.length >= 2) {
        return (partes[0][0] + partes[partes.length - 1][0]).toUpperCase();
    }
    return nome[0].toUpperCase();
}

/**
 * Formata uma data para o padrão brasileiro (DD/MM/AAAA)
 * 
 * @param {string} data - Data no formato ISO
 * @returns {string} Data formatada
 */
function formatarData(data) {
    if (!data) return '-';
    const d = new Date(data + 'T00:00:00');
    return d.toLocaleDateString('pt-BR');
}

/**
 * Retorna o badge HTML do status do agendamento
 * 
 * @param {string} status 
 * @returns {string} HTML do badge
 */
function badgeStatus(status) {
    return `<span class="status-badge status-${status}">${status}</span>`;
}

/**
 * Salva dados do usuário no localStorage após login
 * 
 * @param {object} usuario - Dados do usuário
 */
function salvarSessao(usuario) {
    localStorage.setItem('usuario', JSON.stringify(usuario));
}

/**
 * Recupera dados do usuário do localStorage
 * 
 * @returns {object|null}
 */
function obterSessao() {
    const dados = localStorage.getItem('usuario');
    return dados ? JSON.parse(dados) : null;
}

/**
 * Remove dados da sessão (logout local)
 */
function limparSessao() {
    localStorage.removeItem('usuario');
}

/**
 * Verifica se o usuário está logado
 * Redireciona para a página de login se não estiver
 * 
 * @returns {object|null}
 */
function verificarAuth() {
    const usuario = obterSessao();
    if (!usuario) {
        window.location.href = 'index.html';
        return null;
    }
    return usuario;
}

/**
 * Realiza logout completo (servidor + localStorage)
 */
async function fazerLogout() {
    await apiCall('logout.php', 'POST');
    limparSessao();
    window.location.href = 'index.html';
}

/**
 * Gera o HTML da navbar com base no tipo de usuário
 * 
 * @param {object} usuario - Dados do usuário logado
 * @returns {string} HTML da navbar
 */
function gerarNavbar(usuario) {
    const menuItems = usuario.tipo === 'cliente'
        ? `
            <li class="nav-item"><a class="nav-link" href="dashboard-cliente.html">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="busca.html">Buscar Profissionais</a></li>
            <li class="nav-item"><a class="nav-link" href="meus-agendamentos.html">Meus Agendamentos</a></li>
        `
        : `
            <li class="nav-item"><a class="nav-link" href="dashboard-profissional.html">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link" href="meus-agendamentos.html">Agendamentos</a></li>
        `;

    return `
        <nav class="navbar navbar-expand-lg navbar-custom">
            <div class="container">
                <a class="navbar-brand" href="#">
                    &#127968; ServiçosJá
                </a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarNav">
                    <ul class="navbar-nav me-auto">${menuItems}</ul>
                    <ul class="navbar-nav">
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle" href="#" data-bs-toggle="dropdown">
                                ${usuario.nome}
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end">
                                <li><span class="dropdown-item-text text-muted">${usuario.tipo}</span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="#" onclick="fazerLogout()">Sair</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </div>
        </nav>
    `;
}
