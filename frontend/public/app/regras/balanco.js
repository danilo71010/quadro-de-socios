import { mesCurto } from '../formato/datas.js';
import { SITUACOES } from './situacao.js';

/**
 * Os números do balanço vêm prontos da API. Aqui ficam só as contas de
 * desenho: percentuais e tamanho das barras, sempre sem dividir por zero.
 */

/** Quanto `parte` é de `total`, em inteiro de 0 a 100. */
export function percentual(parte, total) {
  return total > 0 ? Math.min(100, Math.round((parte / total) * 100)) : 0;
}

/** Cada número medido contra o maior da lista (o maior vale 100). */
export function tamanhoDasBarras(numeros) {
  const maior = Math.max(0, ...numeros);

  return numeros.map((numero) => percentual(numero, maior));
}

/**
 * As colunas do gráfico dos meses. Previsto e recebido usam a mesma régua
 * (o maior valor do período), para as alturas serem comparáveis entre si.
 */
export function colunasDosMeses(meses) {
  const maior = Math.max(0, ...meses.flatMap((mes) => [mes.previsto_centavos, mes.recebido_centavos]));

  return meses.map((mes) => ({
    competencia: mes.competencia,
    rotulo: mesCurto(mes.competencia),
    previsto: percentual(mes.previsto_centavos, maior),
    recebido: percentual(mes.recebido_centavos, maior),
    previsto_centavos: mes.previsto_centavos,
    recebido_centavos: mes.recebido_centavos,
  }));
}

/** As situações do quadro social, com a parte de cada uma no total de pessoas. */
export function fatiasDoQuadro(socios) {
  const total = SITUACOES.reduce((soma, [codigo]) => soma + socios[codigo], 0);

  return SITUACOES.map(([codigo, , plural]) => ({
    codigo,
    rotulo: plural,
    quantos: socios[codigo],
    parte: percentual(socios[codigo], total),
  }));
}
