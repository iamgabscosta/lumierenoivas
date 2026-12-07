let tokenCsrf = '';

async function lerRespostaApi(resposta) {
    const dados = await resposta.json();
    if (!resposta.ok) {
        throw new Error(dados.error || 'Não foi possível concluir a solicitação.');
    }
    return dados;
}

async function obterSessaoApi() {
    const resposta = await fetch('api/session.php', {
        credentials: 'same-origin',
        headers: { Accept: 'application/json' }
    });
    const dados = await lerRespostaApi(resposta);
    tokenCsrf = dados.csrfToken;
    return dados;
}

async function enviarApi(caminho, dados) {
    if (!tokenCsrf) await obterSessaoApi();

    const resposta = await fetch(`api/${caminho}`, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-Token': tokenCsrf
        },
        body: JSON.stringify(dados)
    });
    const resultado = await lerRespostaApi(resposta);
    if (resultado.csrfToken) tokenCsrf = resultado.csrfToken;
    return resultado;
}

window.lumiereApi = Object.freeze({
    obterSessao: obterSessaoApi,
    enviar: enviarApi,
    limparToken: () => { tokenCsrf = ''; }
});
