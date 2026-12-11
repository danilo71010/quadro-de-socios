import { apenasErros } from './pessoa.js';

/**
 * Conferência da adesão antes de mandar para a API, com as mesmas mensagens
 * de lá. "Hoje" vem de fora: quem sabe que dia é hoje é quem chama.
 */

const DIA_MINIMO = 1;
const DIA_MAXIMO = 28;
const EMAIL_MAXIMO = 120;
const PADRAO_DATA = /^\d{4}-\d{2}-\d{2}$/;
const PADRAO_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

function texto(valor) {
  return String(valor ?? '').trim();
}

function conferirPlano(valor) {
  return /^[1-9]\d{0,8}$/.test(texto(valor)) ? null : 'Escolha um plano.';
}

function conferirDia(valor) {
  const informado = texto(valor);

  if (informado === '') {
    return 'O dia de vencimento é obrigatório.';
  }

  const dia = /^\d{1,2}$/.test(informado) ? Number(informado) : 0;

  return dia >= DIA_MINIMO && dia <= DIA_MAXIMO
    ? null
    : `O dia de vencimento deve ficar entre ${DIA_MINIMO} e ${DIA_MAXIMO}.`;
}

function conferirDesde(valor, hoje) {
  const desde = texto(valor);

  if (desde === '') {
    return null;
  }

  if (!PADRAO_DATA.test(desde)) {
    return 'A data de adesão deve estar no formato AAAA-MM-DD.';
  }

  return desde > hoje ? 'A data de adesão não pode ser futura.' : null;
}

function conferirEmail(valor) {
  const email = texto(valor);

  if (email === '') {
    return null;
  }

  if (email.length > EMAIL_MAXIMO) {
    return `O e-mail deve ter no máximo ${EMAIL_MAXIMO} caracteres.`;
  }

  return PADRAO_EMAIL.test(email) ? null : 'O e-mail informado é inválido.';
}

/** Devolve { campo: mensagem }, no mesmo formato dos erros da API. */
export function validarAdesao(dados, hoje) {
  return apenasErros({
    plano_id: conferirPlano(dados.plano_id),
    dia_vencimento: conferirDia(dados.dia_vencimento),
    desde: conferirDesde(dados.desde, hoje),
    email: conferirEmail(dados.email),
  });
}
