/**
 * Conversa com a API da secretaria.
 *
 * O endereço da API é montado a partir do endereço da própria página: mesmo
 * protocolo, mesmo host, porta 8081. Página aberta em 127.0.0.1 fala com
 * 127.0.0.1; aberta em localhost, com localhost. Misturar os dois trava em
 * algumas máquinas (o nome resolve para IPv6 e a API só escuta em IPv4).
 */

const PORTA_DA_API = 8081;
const HOST_PADRAO = '127.0.0.1';

export function enderecoDaApi(local) {
  const protocolo = local?.protocol === 'https:' ? 'https:' : 'http:';
  const host = local?.hostname ? local.hostname : HOST_PADRAO;

  return `${protocolo}//${host}:${PORTA_DA_API}`;
}

/** Todo erro de conversa com a API chega assim, com o que a tela precisa. */
export class ErroDaApi extends Error {
  constructor(mensagem, status, codigo = '', campos = {}) {
    super(mensagem);
    this.name = 'ErroDaApi';
    this.status = status;
    this.codigo = codigo;
    this.campos = campos;
  }
}

async function lerJson(resposta) {
  try {
    return await resposta.json();
  } catch {
    return null;
  }
}

/**
 * Monta o cliente. `base` e `buscar` (o fetch) entram por parâmetro para os
 * testes rodarem sem rede; no site, valem os padrões.
 */
export function criarCliente({
  base = enderecoDaApi(globalThis.location),
  buscar = (url, opcoes) => globalThis.fetch(url, opcoes),
} = {}) {
  async function pedir(verbo, caminho, corpo) {
    const opcoes = { method: verbo, headers: { Accept: 'application/json' } };

    if (corpo !== undefined) {
      opcoes.headers['Content-Type'] = 'application/json';
      opcoes.body = JSON.stringify(corpo);
    }

    let resposta;

    try {
      resposta = await buscar(`${base}${caminho}`, opcoes);
    } catch {
      throw new ErroDaApi(`Não foi possível falar com a API em ${base}. Confira se ela está no ar.`, 0);
    }

    if (resposta.status === 204) {
      return null;
    }

    const conteudo = await lerJson(resposta);

    if (!resposta.ok) {
      const erro = conteudo?.error;

      throw new ErroDaApi(
        erro?.message ?? `Erro inesperado (HTTP ${resposta.status}).`,
        resposta.status,
        erro?.code ?? '',
        erro?.fields ?? {},
      );
    }

    // 2xx sem JSON: outro programa respondendo na porta da API, por exemplo.
    if (conteudo === null) {
      throw new ErroDaApi(
        `Resposta inesperada da API (HTTP ${resposta.status}): o corpo não é JSON.`,
        resposta.status,
      );
    }

    return conteudo;
  }

  const dados = async (verbo, caminho, corpo) => (await pedir(verbo, caminho, corpo)).data;

  return {
    fichas: () => dados('GET', '/pessoas'),
    ficha: (id) => dados('GET', `/pessoas/${id}`),
    cadastrar: (pessoa) => dados('POST', '/pessoas', pessoa),
    corrigir: (id, pessoa) => dados('PUT', `/pessoas/${id}`, pessoa),
    excluir: (id) => pedir('DELETE', `/pessoas/${id}`),

    aderir: (id, condicoes) => dados('PUT', `/pessoas/${id}/adesao`, condicoes),
    desligar: (id) => dados('POST', `/pessoas/${id}/adesao/desligamento`),
    readmitir: (id) => dados('DELETE', `/pessoas/${id}/adesao/desligamento`),

    parcelasDaPessoa: (id) => dados('GET', `/pessoas/${id}/mensalidades`),
    parcelasDoMes: async (mes) => {
      const resposta = await pedir('GET', mes ? `/mensalidades?competencia=${mes}` : '/mensalidades');

      return { competencia: resposta.meta.competencia, parcelas: resposta.data };
    },
    lancar: (mes) => dados('POST', '/mensalidades/lancamento', { competencia: mes }),
    baixar: (id, pagamento) => dados('PUT', `/mensalidades/${id}/pagamento`, pagamento),
    estornar: (id) => dados('DELETE', `/mensalidades/${id}/pagamento`),
    cancelar: (id) => pedir('DELETE', `/mensalidades/${id}`),

    planos: () => dados('GET', '/planos'),
    criarPlano: (plano) => dados('POST', '/planos', plano),
    alterarPlano: (id, plano) => dados('PUT', `/planos/${id}`, plano),
    excluirPlano: (id) => pedir('DELETE', `/planos/${id}`),

    balanco: (mes) => dados('GET', mes ? `/balanco?mes=${mes}` : '/balanco'),
  };
}
