function configurarRedefinicaoSenha() {
    const dialogRedefinirSenha = document.querySelector('#dialogRedefinirSenha');
    const formRedefinirSenha = document.querySelector('#formRedefinirSenha');
    if (!dialogRedefinirSenha || !formRedefinirSenha) return;

    const mensagemRedefinirSenha = document.querySelector('#mensagemRedefinirSenha');
    const camposSenha = [
        formRedefinirSenha.querySelector('#novaSenha'),
        formRedefinirSenha.querySelector('#confirmarNovaSenha')
    ];
    const botaoEnviar = formRedefinirSenha.querySelector('button[type="submit"]');
    const queryHash = window.location.hash.split('?')[1] || '';
    const token = new URLSearchParams(queryHash).get('token') || '';
    const tokenValido = /^[a-f0-9]{64}$/i.test(token);

    function voltarParaConta() {
        window.location.hash = '#minhaconta';
    }

    document.querySelector('#fecharDialogRedefinirSenha')
        .addEventListener('click', voltarParaConta);
    document.querySelector('#cancelarRedefinicao')
        .addEventListener('click', voltarParaConta);
    dialogRedefinirSenha.addEventListener('cancel', (event) => {
        event.preventDefault();
        voltarParaConta();
    });

    if (!tokenValido) {
        mensagemRedefinirSenha.textContent =
            'Este link está inválido ou expirou. Solicite uma nova redefinição.';
        camposSenha.forEach((campo) => { campo.disabled = true; });
        botaoEnviar.disabled = true;
    }

    if (!dialogRedefinirSenha.open) dialogRedefinirSenha.showModal();
    if (tokenValido) camposSenha[0].focus();

    formRedefinirSenha.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!tokenValido || !formRedefinirSenha.reportValidity()) return;

        const senha = camposSenha[0].value;
        const confirmarSenha = camposSenha[1].value;
        if (senha !== confirmarSenha) {
            mensagemRedefinirSenha.textContent = 'As senhas não conferem.';
            return;
        }

        botaoEnviar.disabled = true;
        mensagemRedefinirSenha.textContent = 'Atualizando sua senha...';

        try {
            const resposta = await window.lumiereApi.enviar('auth/reset-password.php', {
                token,
                password: senha,
                confirmation: confirmarSenha
            });
            formRedefinirSenha.hidden = true;
            document.querySelector('#redefinicaoConcluida').hidden = false;
            document.querySelector('#mensagemConclusaoRedefinicao').textContent =
                resposta.message || 'Senha atualizada. Entre com sua nova senha.';
            window.lumiereApi.limparToken();
            window.history.replaceState(
                null,
                '',
                `${window.location.pathname}#redefinir-senha`
            );
        } catch (erro) {
            mensagemRedefinirSenha.textContent = erro.message
                || 'Não foi possível redefinir a senha. Solicite um novo link.';
        } finally {
            botaoEnviar.disabled = false;
        }
    });
}

window.configurarRedefinicaoSenha = configurarRedefinicaoSenha;
