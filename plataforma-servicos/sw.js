/**
 * ============================================================
 * SERVICE WORKER - ServiçosJá PWA
 * ============================================================
 * O Service Worker é um script que roda em segundo plano no navegador,
 * independente da página web. Ele permite:
 * 
 * 1. Cache de recursos estáticos (CSS, JS, HTML)
 * 2. Funcionamento offline básico
 * 3. Melhor performance com cache-first strategy
 * 
 * Ciclo de vida:
 * - install: Faz o cache dos recursos essenciais
 * - activate: Limpa caches antigos
 * - fetch: Intercepta requisições de rede
 * ============================================================
 */

// Nome e versão do cache (altere a versão para forçar atualização)
const CACHE_NAME = 'servicosja-v1';

// Lista de recursos que serão cacheados na instalação
// Esses arquivos ficam disponíveis mesmo sem internet
const RECURSOS_CACHE = [
    './',
    './index.html',
    './dashboard-cliente.html',
    './dashboard-profissional.html',
    './busca.html',
    './perfil-profissional.html',
    './meus-agendamentos.html',
    './assets/css/style.css',
    './assets/js/app.js',
    './manifest.json',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js'
];

/**
 * Evento INSTALL
 * 
 * Executado quando o Service Worker é instalado pela primeira vez.
 * Aqui fazemos o "pre-cache" dos recursos essenciais da aplicação.
 * O waitUntil() garante que a instalação só termine quando
 * todos os recursos forem cacheados.
 */
self.addEventListener('install', (event) => {
    console.log('[SW] Instalando Service Worker...');

    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => {
                console.log('[SW] Cacheando recursos essenciais');
                return cache.addAll(RECURSOS_CACHE);
            })
            .then(() => {
                // skipWaiting() ativa o novo SW imediatamente,
                // sem esperar que todas as abas sejam fechadas
                return self.skipWaiting();
            })
    );
});

/**
 * Evento ACTIVATE
 * 
 * Executado quando o Service Worker se torna ativo.
 * Usado para limpar caches de versões anteriores,
 * evitando que o armazenamento fique cheio.
 */
self.addEventListener('activate', (event) => {
    console.log('[SW] Ativando Service Worker...');

    event.waitUntil(
        caches.keys()
            .then((cacheNames) => {
                return Promise.all(
                    cacheNames
                        .filter((name) => name !== CACHE_NAME)
                        .map((name) => {
                            console.log('[SW] Removendo cache antigo:', name);
                            return caches.delete(name);
                        })
                );
            })
            .then(() => {
                // Garante que o SW controla todas as abas imediatamente
                return self.clients.claim();
            })
    );
});

/**
 * Evento FETCH
 * 
 * Intercepta todas as requisições de rede da aplicação.
 * 
 * Estratégia: Network First com fallback para Cache
 * - Primeiro tenta buscar da rede (para dados sempre atualizados)
 * - Se a rede falhar, usa a versão em cache
 * - Para API calls, sempre tenta a rede primeiro
 * - Para recursos estáticos, pode usar cache primeiro
 */
self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    // Para chamadas de API, sempre tenta a rede primeiro
    if (url.pathname.includes('/api/')) {
        event.respondWith(
            fetch(event.request)
                .catch(() => {
                    return new Response(
                        JSON.stringify({
                            sucesso: false,
                            mensagem: 'Sem conexão com a internet. Tente novamente mais tarde.'
                        }),
                        {
                            headers: { 'Content-Type': 'application/json' }
                        }
                    );
                })
        );
        return;
    }

    // Para recursos estáticos: tenta cache primeiro, depois rede
    event.respondWith(
        caches.match(event.request)
            .then((response) => {
                if (response) {
                    return response;
                }

                // Se não está no cache, busca na rede e cacheia
                return fetch(event.request)
                    .then((networkResponse) => {
                        // Só cacheia respostas válidas
                        if (networkResponse && networkResponse.status === 200) {
                            const responseClone = networkResponse.clone();
                            caches.open(CACHE_NAME)
                                .then((cache) => {
                                    cache.put(event.request, responseClone);
                                });
                        }
                        return networkResponse;
                    })
                    .catch(() => {
                        // Fallback para página offline (se existir)
                        if (event.request.destination === 'document') {
                            return caches.match('./index.html');
                        }
                    });
            })
    );
});
