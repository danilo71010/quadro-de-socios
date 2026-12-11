import { dataBr } from '../formato/datas.js';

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
