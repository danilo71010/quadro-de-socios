import { dataBr, mesPorExtenso } from '../formato/datas.js';

/** Como uma mensalidade é dita na tela. O estado vem calculado pela API. */

export const FORMAS = [
  ['pix', 'Pix'],
  ['dinheiro', 'Dinheiro'],
  ['cartao', 'Cartão'],
  ['boleto', 'Boleto'],
];

const ESTADOS = { paga: 'Paga', vencida: 'Vencida', a_vencer: 'A vencer' };

export function rotuloDaForma(codigo) {
  return FORMAS.find(([chave]) => chave === codigo)?.[1] ?? '';
}

export function rotuloDoEstado(codigo) {
  return ESTADOS[codigo] ?? '';
}

export function descricaoDaParcela(parcela) {
  if (parcela.estado === 'paga') {
    return `paga em ${dataBr(parcela.paga_em)} (${rotuloDaForma(parcela.forma)})`;
  }

  return `${parcela.estado === 'vencida' ? 'venceu' : 'vence'} em ${dataBr(parcela.vencimento)}`;
}

/** Totais da lista de um mês: contagem por estado e somas em centavos. */
export function resumoDoMes(parcelas) {
  const resumo = {
    todas: parcelas.length, paga: 0, vencida: 0, a_vencer: 0, previsto_centavos: 0, recebido_centavos: 0, aberto_centavos: 0,
  };

  parcelas.forEach((parcela) => {
    resumo[parcela.estado] += 1;
    resumo.previsto_centavos += parcela.valor_centavos;
    resumo[parcela.estado === 'paga' ? 'recebido_centavos' : 'aberto_centavos'] += parcela.valor_centavos;
  });

  return resumo;
}

/** estado: 'todas', 'paga', 'vencida' ou 'a_vencer'. */
export function filtrarParcelas(parcelas, estado) {
  return estado === 'todas' ? parcelas : parcelas.filter((parcela) => parcela.estado === estado);
}

/** O que dizer depois de lançar as mensalidades de um mês. */
export function recadoDoLancamento({ competencia, criadas, existentes }) {
  const mes = mesPorExtenso(competencia);

  if (criadas > 0) {
    return criadas === 1 ? `1 mensalidade lançada para ${mes}.` : `${criadas} mensalidades lançadas para ${mes}.`;
  }

  return existentes > 0
    ? `Nada a lançar: as ${existentes} mensalidades de ${mes} já existiam.`
    : `Nada a lançar: não há sócios ativos em ${mes}.`;
}
