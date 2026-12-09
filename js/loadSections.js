const conteudoPrincipal = document.querySelector('#conteudoPrincipal');
const linksDeSecao = [...document.querySelectorAll('[data-section]')];
const logoNavbar = document.querySelector('.navbar-logo img');
const botaoMenuMobile = document.querySelector('#botaoMenuMobile');
const menuMobile = document.querySelector('#menuMobile');
const fecharMenuMobile = document.querySelector('#fecharMenuMobile');
const botaoSacola = document.querySelector('#abrirSacola');
const logoLumiere = 'assets/logo/logo.png';
const logoVizzore = 'assets/logo/VizzoreLogo.png';

function alternarMenuMobile(aberto) {
    botaoMenuMobile.setAttribute('aria-expanded', String(aberto));
    botaoMenuMobile.setAttribute('aria-label', aberto ? 'Fechar menu' : 'Abrir menu');
    menuMobile.hidden = !aberto;
    document.documentElement.classList.toggle('menu-mobile-aberto', aberto);
}

botaoMenuMobile.addEventListener('click', () => {
    alternarMenuMobile(botaoMenuMobile.getAttribute('aria-expanded') !== 'true');
});

fecharMenuMobile.addEventListener('click', () => alternarMenuMobile(false));

botaoSacola.addEventListener('click', () => alternarMenuMobile(false));

menuMobile.querySelectorAll('a').forEach((link) => {
    link.addEventListener('click', () => alternarMenuMobile(false));
});

menuMobile.addEventListener('click', (event) => {
    if (event.target === menuMobile) alternarMenuMobile(false);
});

document.addEventListener('click', (event) => {
    if (
        botaoMenuMobile.getAttribute('aria-expanded') === 'true'
        && !event.target.closest('.navbar')
    ) {
        alternarMenuMobile(false);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && botaoMenuMobile.getAttribute('aria-expanded') === 'true') {
        alternarMenuMobile(false);
        botaoMenuMobile.focus();
    }
});

function atualizarLogoNavbar(ehTernos) {
    if (!logoNavbar) return;

    logoNavbar.src = ehTernos ? logoVizzore : logoLumiere;
    logoNavbar.alt = ehTernos ? 'Logo Vizzore' : 'Logo Lumière Noivas';
}

function configurarCamposIndicacao() {
    const origemContato = conteudoPrincipal.querySelector('#ondevoceconheceLumiere');
    const camposIndicacao = [...conteudoPrincipal.querySelectorAll('[data-campo-indicacao]')];
    const camposOutros = [...conteudoPrincipal.querySelectorAll('[data-campo-outros]')];

    if (!origemContato) return;

    function alternarCampos(campos, mostrar) {
        campos.forEach((grupo) => {
            grupo.hidden = !mostrar;
            const campo = grupo.querySelector('input');
            campo.required = mostrar;

            if (!mostrar) campo.value = '';
        });
    }

    function atualizarCamposIndicacao() {
        alternarCampos(camposIndicacao, origemContato.value === 'indicacao');
        alternarCampos(camposOutros, origemContato.value === 'outros');
    }

    origemContato.addEventListener('change', atualizarCamposIndicacao);
    atualizarCamposIndicacao();
}

document.addEventListener('click', (event) => {
    const botao = event.target.closest('.catalogo-ternos-botao-sacola');
    if (!botao) return;

    botao.textContent = 'Adicionado à sacola';
    botao.classList.add('adicionado');
    botao.setAttribute('aria-label', 'Terno adicionado à sacola');

    window.setTimeout(() => {
        botao.textContent = 'Adicionar à sacola';
        botao.classList.remove('adicionado');
        botao.removeAttribute('aria-label');
    }, 2200);
});

async function carregarSecao(link, atualizarHistorico = true) {
    const arquivo = link.dataset.section;
    const titulo = link.hash === '#ternos'
        ? 'Ternos'
        : link.querySelector('img')?.alt || link.textContent.trim();
    const paginaSemBarra = [
        '#contato',
        '#minhaconta',
        '#politicaprivacidade',
        '#termosdeuso',
        '#comprasentregas',
        '#trocasdevolucoes'
    ].includes(link.hash);

    const ehTernos = link.hash === '#ternos';
    document.documentElement.classList.toggle('tema-ternos', ehTernos);
    atualizarLogoNavbar(ehTernos);
    document.documentElement.classList.toggle('pagina-sem-scrollbar', paginaSemBarra);
    conteudoPrincipal.setAttribute('aria-busy', 'true');

    try {
        const resposta = await fetch(arquivo);

        if (!resposta.ok) {
            throw new Error(`Erro ${resposta.status}`);
        }

        const html = await resposta.text();
        window.scrollTo(0, 0);
        conteudoPrincipal.classList.remove('section-visible');
        conteudoPrincipal.innerHTML = html.trim() || `
            <section class="secao-vazia">
                <h1>${titulo}</h1>
                <p>Conteúdo em breve.</p>
            </section>
        `;
        requestAnimationFrame(() => conteudoPrincipal.classList.add('section-visible'));
        configurarCamposIndicacao();
        window.configurarContato?.();
        window.configurarMinhaConta?.();
        window.configurarRedefinicaoSenha?.();

        linksDeSecao.forEach((item) => item.removeAttribute('aria-current'));
        link.setAttribute('aria-current', 'page');

        if (atualizarHistorico) {
            history.pushState({ secao: link.hash }, '', link.hash);
        }
        conteudoPrincipal.focus({ preventScroll: true });
    } catch (erro) {
        conteudoPrincipal.innerHTML = `
            <section class="secao-erro" role="alert">
                <h1>Não foi possível carregar ${titulo}</h1>
                <p>Abra o projeto por um servidor local e tente novamente.</p>
            </section>
        `;
        console.error('Falha ao carregar seção:', erro);
    } finally {
        conteudoPrincipal.removeAttribute('aria-busy');
    }
}

linksDeSecao.forEach((link) => {
    link.addEventListener('click', (event) => {
        event.preventDefault();
        carregarSecao(link);
    });
});

function carregarPeloHash() {
    const hashSecao = window.location.hash.split('?')[0];
    const link = linksDeSecao.find((item) => item.hash === hashSecao);
    if (link) carregarSecao(link, false);
}

window.addEventListener('popstate', carregarPeloHash);
window.addEventListener('hashchange', carregarPeloHash);
carregarPeloHash();
