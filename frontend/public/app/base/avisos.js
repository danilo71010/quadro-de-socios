import { el, trocar } from './dom.js';

/**
 * O recado no canto da tela: "Baixa registrada.", "Há sócios neste plano...".
 * Fica numa região viva, para o leitor de tela anunciar sem tirar o foco.
 */

const TEMPO_NA_TELA = 6000;

export function criarAvisos() {
  const elemento = el('div', { classe: 'avisos', role: 'status', 'aria-live': 'polite' });
  let relogio = null;

  function calar() {
    clearTimeout(relogio);
    trocar(elemento);
  }

  /** tom: 'bom' para o que deu certo, 'ruim' para o que foi recusado. */
  function dizer(texto, tom = 'bom') {
    calar();

    trocar(elemento, el('p', { classe: `aviso aviso--${tom}` },
      el('span', { classe: 'aviso__texto', texto }),
      el('button', { type: 'button', classe: 'aviso__fechar', 'aria-label': 'Fechar aviso', texto: '×', ao: { click: calar } })));

    relogio = setTimeout(calar, TEMPO_NA_TELA);
  }

  return { elemento, dizer };
}
