import { mesValido } from '../formato/datas.js';

/**
 * O que está aberto fica na barra de endereços, como consulta:
 *   ?aba=cobranca&pessoa=7&mes=2026-11
 * Assim voltar, avançar e recarregar funcionam, e dá para guardar o endereço
 * de uma ficha.
 */

export const ABAS = ['ficha', 'cobranca', 'planos', 'balanco'];

const ABA_PADRAO = 'ficha';

function lerPessoa(valor) {
  if (valor === 'nova') {
    return 'nova';
  }

  return /^[1-9]\d{0,8}$/.test(valor ?? '') ? Number(valor) : null;
}

/** Lê `location.search`. O que não fizer sentido é ignorado, sem erro. */
export function lerEndereco(busca) {
  const consulta = new URLSearchParams(busca);
  const aba = consulta.get('aba');
  const mes = consulta.get('mes');

  return {
    aba: ABAS.includes(aba) ? aba : ABA_PADRAO,
    pessoa: lerPessoa(consulta.get('pessoa')),
    mes: mesValido(mes) ? mes : null,
  };
}

/** Devolve a consulta ("?..."), ou texto vazio quando tudo está no padrão. */
export function montarEndereco({ aba = ABA_PADRAO, pessoa = null, mes = null }) {
  const partes = [];

  if (aba !== ABA_PADRAO) {
    partes.push(`aba=${aba}`);
  }

  if (pessoa !== null) {
    partes.push(`pessoa=${pessoa}`);
  }

  if (mes !== null) {
    partes.push(`mes=${mes}`);
  }

  return partes.length === 0 ? '' : `?${partes.join('&')}`;
}
