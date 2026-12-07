function configurarMinhaConta() {
    const formLogin = document.querySelector('#formLogin');
    const formCadastro = document.querySelector('#formCadastro');
    if (!formLogin || !formCadastro) return;

    const mensagemLogin = document.querySelector('#mensagemLogin');
    const mensagemCadastro = document.querySelector('#mensagemCadastro');
    const mensagemPerfil = document.querySelector('#mensagemPerfil');
    const aceitarTermos = document.querySelector('#aceitarTermos');
    const botaoCriarConta = document.querySelector('#botaoCriarConta');
    const colunasContas = document.querySelector('.contas-colunas');
    const sessaoAtiva = document.querySelector('#sessaoAtivaConta');
    const boasVindas = document.querySelector('#boasVindasConta');
    const formPerfil = document.querySelector('#formPerfil');
    const botaoSair = document.querySelector('#botaoSairConta');
    const abrirRecuperarSenha = document.querySelector('#abrirRecuperarSenha');
    const dialogRecuperarSenha = document.querySelector('#dialogRecuperarSenha');
    const tituloRecuperarSenha = document.querySelector('#tituloRecuperarSenha');
    const fecharRecuperarSenha = document.querySelector('#fecharRecuperarSenha');
    const cancelarRecuperacao = document.querySelector('#cancelarRecuperacao');
    const formRecuperarSenha = document.querySelector('#formRecuperarSenha');
    const mensagemRecuperacao = document.querySelector('#mensagemRecuperacao');

    function atualizarBotaoCadastro() {
        botaoCriarConta.disabled = !aceitarTermos.checked;
    }

    function mostrarConta(conta) {
        colunasContas.hidden = Boolean(conta);
        sessaoAtiva.hidden = !conta;
        if (!conta) return;

        boasVindas.textContent = `Olá, ${conta.name}.`;
        formPerfil.querySelector('#nomePerfil').value = conta.name;
        formPerfil.querySelector('#emailPerfil').value = conta.email;
        formPerfil.querySelector('#telefonePerfil').value = conta.phone;
    }

    function mostrarErro(elemento, erro, mensagemPadrao) {
        elemento.textContent = erro.message || mensagemPadrao;
    }

    async function enviarFormulario(formulario, caminho, dados, status, mensagemPadrao) {
        const botao = formulario.querySelector('button[type="submit"]');
        botao.disabled = true;
        status.textContent = 'Enviando...';

        try {
            const resposta = await window.lumiereApi.enviar(caminho, dados);
            status.textContent = resposta.message || mensagemPadrao;
            return resposta;
        } catch (erro) {
            mostrarErro(status, erro, mensagemPadrao);
            return null;
        } finally {
            botao.disabled = false;
        }
    }

    formLogin.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!formLogin.reportValidity()) return;

        const resposta = await enviarFormulario(
            formLogin,
            'auth/login.php',
            {
                email: formLogin.querySelector('#emailLogin').value.trim(),
                password: formLogin.querySelector('#senhaLogin').value
            },
            mensagemLogin,
            'Não foi possível entrar. Tente novamente.'
        );

        if (resposta?.account) {
            formLogin.reset();
            mostrarConta(resposta.account);
            mensagemPerfil.textContent = resposta.message;
        }
    });

    aceitarTermos.addEventListener('change', atualizarBotaoCadastro);
    atualizarBotaoCadastro();

    formCadastro.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!formCadastro.reportValidity()) return;

        const senha = formCadastro.querySelector('#senhaCadastro').value;
        const confirmarSenha = formCadastro.querySelector('#confirmarSenhaCadastro').value;
        if (senha !== confirmarSenha) {
            mensagemCadastro.textContent = 'As senhas não conferem.';
            return;
        }

        const resposta = await enviarFormulario(
            formCadastro,
            'auth/register.php',
            {
                name: formCadastro.querySelector('#nomeCadastro').value.trim(),
                email: formCadastro.querySelector('#emailCadastro').value.trim(),
                phone: formCadastro.querySelector('#telefoneCadastro').value.trim(),
                password: senha,
                confirmation: confirmarSenha,
                termsAccepted: aceitarTermos.checked
            },
            mensagemCadastro,
            'Não foi possível criar a conta. Tente novamente.'
        );

        if (resposta?.account) {
            formCadastro.reset();
            atualizarBotaoCadastro();
            mostrarConta(resposta.account);
            mensagemPerfil.textContent = resposta.message;
        }
    });

    formPerfil.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!formPerfil.reportValidity()) return;

        const resposta = await enviarFormulario(
            formPerfil,
            'auth/profile.php',
            {
                name: formPerfil.querySelector('#nomePerfil').value.trim(),
                phone: formPerfil.querySelector('#telefonePerfil').value.trim()
            },
            mensagemPerfil,
            'Não foi possível atualizar seus dados.'
        );

        if (resposta?.account) mostrarConta(resposta.account);
    });

    botaoSair.addEventListener('click', async () => {
        botaoSair.disabled = true;
        try {
            await window.lumiereApi.enviar('auth/logout.php', {});
            window.lumiereApi.limparToken();
            mostrarConta(null);
            mensagemLogin.textContent = 'Você saiu da sua conta.';
        } catch (erro) {
            mostrarErro(mensagemPerfil, erro, 'Não foi possível sair da conta.');
        } finally {
            botaoSair.disabled = false;
        }
    });

    function abrirDialogoRecuperacao() {
        tituloRecuperarSenha.textContent = 'Recuperar senha';
        if (!dialogRecuperarSenha.open) dialogRecuperarSenha.showModal();
        formRecuperarSenha.querySelector('#emailRecuperacao').focus();
    }

    abrirRecuperarSenha.addEventListener('click', abrirDialogoRecuperacao);

    [fecharRecuperarSenha, cancelarRecuperacao].forEach((botao) => {
        botao.addEventListener('click', () => dialogRecuperarSenha.close());
    });

    formRecuperarSenha.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!formRecuperarSenha.reportValidity()) return;

        await enviarFormulario(
            formRecuperarSenha,
            'auth/forgot-password.php',
            { email: formRecuperarSenha.querySelector('#emailRecuperacao').value.trim() },
            mensagemRecuperacao,
            'Não foi possível solicitar a recuperação.'
        );
    });

    window.lumiereApi.obterSessao().then(({ account }) => {
        mostrarConta(account);
    }).catch((erro) => {
        mostrarErro(
            mensagemLogin,
            erro,
            'Não foi possível conectar ao serviço de contas.'
        );
    });
}

window.configurarMinhaConta = configurarMinhaConta;
