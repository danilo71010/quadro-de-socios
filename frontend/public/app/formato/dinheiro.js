/**
 * Dinheiro na tela. A API só fala em centavos inteiros; aqui eles viram
 * "R$ 1.234,56" e voltam. Nada de ponto flutuante no caminho.
 */

export function reais(centavos) {
  const total = Number.isInteger(centavos) ? centavos : 0;
  const inteiro = String(Math.floor(Math.abs(total) / 100)).replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  const fracao = String(Math.abs(total) % 100).padStart(2, '0');

  return `${total < 0 ? '-' : ''}R$ ${inteiro},${fracao}`;
}

/**
 * Lê o que a pessoa digitou ("45", "45,5", "R$ 1.234,56") e devolve centavos.
 * Devolve null quando o texto não é um valor em reais.
 */
export function centavosDe(texto) {
  const limpo = String(texto ?? '').replace(/R\$/i, '').replace(/\s/g, '');

  // "1.234,56": ponto separa milhar. "45.50": ponto no lugar da vírgula.
  const normal = limpo.includes(',') ? limpo.replaceAll('.', '').replace(',', '.') : limpo;
  const partes = /^(\d{1,9})(?:\.(\d{1,2}))?$/.exec(normal);

  if (partes === null) {
    return null;
  }

  return Number(partes[1]) * 100 + Number((partes[2] ?? '').padEnd(2, '0'));
}
