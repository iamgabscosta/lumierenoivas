function configurarContato() {
    const form = document.querySelector('#formContato');
    if (!form) return;

    const mensagem = document.querySelector('#mensagemContato');
    const botaoEnviar = form.querySelector('button[type="submit"]');

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;

        const valor = (nome) => form.querySelector(`[name="${nome}"]`).value.trim();
        const dados = {
            name: valor('nome'),
            email: valor('email'),
            phone: valor('telefone'),
            source: valor('ondevoceconheceLumiere'),
            referralName: valor('nomeIndicacao'),
            referralPhone: valor('telefoneIndicacao'),
            otherSource: valor('outraOrigem'),
            subject: valor('assunto'),
            message: valor('mensagem'),
            website: valor('website')
        };

        botaoEnviar.disabled = true;
        mensagem.textContent = 'Enviando sua mensagem...';

        try {
            const resposta = await window.lumiereApi.enviar('contact.php', dados);
            mensagem.textContent = resposta.message;
            form.reset();
            form.querySelector('#ondevoceconheceLumiere')
                .dispatchEvent(new Event('change', { bubbles: true }));
        } catch (erro) {
            mensagem.textContent = erro.message
                || 'Não foi possível enviar a mensagem. Tente novamente.';
        } finally {
            botaoEnviar.disabled = false;
        }
    });
}

window.configurarContato = configurarContato;
