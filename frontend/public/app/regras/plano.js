import { centavosDe, reais } from '../formato/dinheiro.js';
import { apenasErros } from './pessoa.js';

/**
 * O plano como é digitado na tela: o valor vem em reais ("45,00") e vai
 * para a API em centavos. As mensagens repetem as da API.
 */

const NOME_MINIMO = 2;
const NOME_MAXIMO = 60;
const VALOR_MINIMO = 100;
const VALOR_MAXIMO = 1000000;

function nomeLimpo(valor) {
  return String(valor ?? '').trim().replace(/\s+/g, ' ');
}

function conferirNome(nome) {
  if (nome === '') {
    return 'O nome do plano é obrigatório.';
  }

  return nome.length >= NOME_MINIMO && nome.length <= NOME_MAXIMO
    ? null
    : `O nome do plano deve ter entre ${NOME_MINIMO} e ${NOME_MAXIMO} caracteres.`;
}

function conferirValor(digitado) {
  if (String(digitado ?? '').trim() === '') {
    return 'O valor mensal é obrigatório.';
  }

  const centavos = centavosDe(digitado);

  if (centavos === null) {
    return 'Escreva o valor em reais, como 45,00.';
  }

  return centavos >= VALOR_MINIMO && centavos <= VALOR_MAXIMO
    ? null
    : `O valor mensal deve ficar entre ${reais(VALOR_MINIMO)} e ${reais(VALOR_MAXIMO)}.`;
}

/** Recebe o formulário ({ nome, valor_centavos: "45,00" }); devolve { campo: mensagem }. */
export function validarPlano(dados) {
  return apenasErros({
    nome: conferirNome(nomeLimpo(dados.nome)),
    valor_centavos: conferirValor(dados.valor_centavos),
  });
}

/** Do formulário para o corpo do pedido: nome arrumado e valor em centavos. */
export function lerPlano(dados) {
  return { nome: nomeLimpo(dados.nome), valor_centavos: centavosDe(dados.valor_centavos) };
}

/** O valor de um plano como texto de campo, sem o "R$": 2500 vira "25,00". */
export function valorParaCampo(centavos) {
  return reais(centavos).replace('R$ ', '');
}
