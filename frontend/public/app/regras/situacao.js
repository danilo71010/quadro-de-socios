import { somenteDigitos } from '../formato/cpf.js';
import { reais } from '../formato/dinheiro.js';

/**
 * A situação de cada pessoa vem calculada pela API. Aqui ficam só as contas
 * de tela: rótulos, contagem para os filtros e a busca do quadro.
 */

export const SITUACOES = [
  ['em_dia', 'Em dia', 'Em dia'],
  ['atrasado', 'Atrasado', 'Atrasados'],
  ['desligado', 'Desligado', 'Desligados'],
  ['sem_adesao', 'Sem adesão', 'Sem adesão'],
];

export function rotuloDaSituacao(codigo) {
  return SITUACOES.find(([chave]) => chave === codigo)?.[1] ?? '';
}

/** { todos, em_dia, atrasado, desligado, sem_adesao } */
export function contarPorSituacao(fichas) {
  const contagem = { todos: fichas.length };

  SITUACOES.forEach(([codigo]) => {
    contagem[codigo] = fichas.filter((ficha) => ficha.situacao.codigo === codigo).length;
  });

  return contagem;
}

/** Minúsculas e sem acento: "José Antônio" e "jose antonio" são a mesma busca. */
function simples(texto) {
  return String(texto ?? '').normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase().trim();
}

function combina(ficha, busca) {
  const termo = simples(busca);

  if (termo === '') {
    return true;
  }

  if (simples(ficha.nome).includes(termo)) {
    return true;
  }

  const numeros = somenteDigitos(termo);

  // Só vale como CPF ou matrícula quando a busca é feita de números e pontuação.
  if (numeros === '' || /[a-z]/.test(termo)) {
    return false;
  }

  return ficha.cpf.includes(numeros) || String(ficha.adesao?.matricula ?? '') === String(Number(numeros));
}

export function filtrarFichas(fichas, { situacao = 'todos', busca = '' } = {}) {
  return fichas.filter((ficha) => (situacao === 'todos' || ficha.situacao.codigo === situacao) && combina(ficha, busca));
}

const ALFABETO = new Intl.Collator('pt-BR', { sensitivity: 'base' });

/** Cópia da lista em ordem alfabética do português (Í junto do I). */
export function emOrdemAlfabetica(fichas) {
  return [...fichas].sort((a, b) => ALFABETO.compare(a.nome, b.nome));
}

export function numeroDeMatricula(matricula) {
  return `nº ${String(matricula).padStart(4, '0')}`;
}

export function resumoDaDivida(situacao) {
  if (situacao.parcelas_vencidas < 1) {
    return '';
  }

  const parcelas = situacao.parcelas_vencidas === 1 ? '1 parcela' : `${situacao.parcelas_vencidas} parcelas`;

  return `deve ${reais(situacao.devido_centavos)} (${parcelas})`;
}
