const formRedefinirSenha = document.querySelector('#formRedefinirSenha');
const mensagemRedefinirSenha = document.querySelector('#mensagemRedefinirSenha');
const tokenRedefinicao = new URLSearchParams(window.location.search).get('token') || '';

if (!/^[a-f0-9]{64}$/i.test(tokenRedefinicao)) {
    formRedefinirSenha.hidden = true;
    mensagemRedefinirSenha.textContent = 'Este link está inválido ou expirou. Solicite uma nova redefinição.';
} else {
    formRedefinirSenha.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!formRedefinirSenha.reportValidity()) return;

        const senha = formRedefinirSenha.querySelector('#novaSenha').value;
        const confirmarSenha = formRedefinirSenha.querySelector('#confirmarNovaSenha').value;
        if (senha !== confirmarSenha) {
            mensagemRedefinirSenha.textContent = 'As senhas não conferem.';
            return;
        }

        const botao = formRedefinirSenha.querySelector('button[type="submit"]');
        botao.disabled = true;
        mensagemRedefinirSenha.textContent = 'Atualizando sua senha...';

        try {
            const resposta = await window.lumiereApi.enviar('auth/reset-password.php', {
                token: tokenRedefinicao,
                password: senha,
                confirmation: confirmarSenha
            });
            formRedefinirSenha.hidden = true;
            document.querySelector('#redefinicaoConcluida').hidden = false;
            document.querySelector('#linkVoltarLogin').hidden = true;
            mensagemRedefinirSenha.textContent = resposta.message;
            window.lumiereApi.limparToken();
            const url = new URL(window.location.href);
            url.searchParams.delete('token');
            window.history.replaceState(null, '', `${url.pathname}${url.search}`);
        } catch (erro) {
            mensagemRedefinirSenha.textContent = erro.message
                || 'Não foi possível redefinir a senha. Solicite um novo link.';
        } finally {
            botao.disabled = false;
        }
    });
}
