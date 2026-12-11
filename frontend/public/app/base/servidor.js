const PORTA_DA_API = 8081;
const ENDERECO_PADRAO = `http://127.0.0.1:${PORTA_DA_API}`;

/**
 * Endereço da API a partir do endereço da página: mesmo protocolo, mesmo host,
 * porta 8081. Quem abre o site em 127.0.0.1 fala com a API em 127.0.0.1; quem
 * abre em localhost fala com localhost. Misturar os dois trava em algumas
 * máquinas Windows.
 */
export function enderecoDaApi(local) {
  if (!local || !local.hostname || !/^https?:$/.test(local.protocol)) {
    return ENDERECO_PADRAO;
  }

  return `${local.protocol}//${local.hostname}:${PORTA_DA_API}`;
}
