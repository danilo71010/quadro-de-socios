import { cpfValido, formatarCpf, mascararCampoDeCpf, somenteDigitos } from '../../public/app/formato/cpf.js';
import { afirmarIgual } from '../assertivas.js';

/**
 * Cpf no navegador: máscara e dígito verificador.
 * A validação do cliente é conveniência; a fonte da verdade é a API.
 */
export function testeCpf() {
  let casos = 0;

  afirmarIgual('11144477735', somenteDigitos('111.444.777-35'), 'remove a máscara');
  casos += 1;
  afirmarIgual('', somenteDigitos(null), 'valor nulo vira string vazia');
  casos += 1;

  afirmarIgual('111.444.777-35', formatarCpf('11144477735'), 'formata os onze dígitos');
  casos += 1;
  afirmarIgual('111.4', formatarCpf('1114'), 'formata parcialmente enquanto digita');
  casos += 1;
  afirmarIgual('111.444.777-35', formatarCpf('111.444.777-3599'), 'descarta dígitos além do 11º');
  casos += 1;

  afirmarIgual(true, cpfValido('111.444.777-35'), 'aceita CPF com verificadores corretos');
  casos += 1;

  ['11144477735', '52998224725', '12345678909'].forEach((valido) => {
    afirmarIgual(true, cpfValido(valido), `aceita ${valido}`);
    casos += 1;
  });

  afirmarIgual(false, cpfValido('11144477736'), 'recusa verificador trocado');
  casos += 1;
  afirmarIgual(false, cpfValido('11111111111'), 'recusa onze dígitos iguais');
  casos += 1;
  afirmarIgual(false, cpfValido('123'), 'recusa número com menos de onze dígitos');
  casos += 1;
  afirmarIgual(false, cpfValido(''), 'recusa vazio');
  casos += 1;
  afirmarIgual(false, cpfValido('abc'), 'recusa letras');
  casos += 1;

  return casos;
}

/** Campo de texto falso: só o que a máscara lê e escreve. */
function campo(valor, cursor) {
  return {
    value: valor,
    selectionStart: cursor,
    selectionEnd: cursor,
    setSelectionRange(inicio, fim) {
      this.selectionStart = inicio;
      this.selectionEnd = fim;
    },
  };
}

/**
 * Máscara no campo: o valor formata, e o cursor não pula para o fim.
 * Sem preservar o cursor, corrigir um dígito no meio do CPF é impossível.
 */
export function testeMascaraDeCpf() {
  let casos = 0;

  const digitando = campo('1114', 4);
  mascararCampoDeCpf(digitando);
  afirmarIgual('111.4', digitando.value, 'aplica a máscara enquanto digita');
  casos += 1;
  afirmarIgual(5, digitando.selectionStart, 'e deixa o cursor depois do dígito digitado');
  casos += 1;

  const noMeio = campo('11144477735', 5);
  mascararCampoDeCpf(noMeio);
  afirmarIgual('111.444.777-35', noMeio.value, 'formata o CPF completo');
  casos += 1;
  afirmarIgual(6, noMeio.selectionStart, 'sem jogar o cursor para o fim ao editar no meio');
  casos += 1;

  const inserindo = campo('111944477735', 4);
  mascararCampoDeCpf(inserindo);
  afirmarIgual('111.944.477-73', inserindo.value, 'descarta o 12º dígito em vez de crescer');
  casos += 1;
  afirmarIgual(5, inserindo.selectionStart, 'mantendo a posição relativa aos dígitos');
  casos += 1;

  const vazio = campo('', 0);
  mascararCampoDeCpf(vazio);
  afirmarIgual('', vazio.value, 'campo vazio continua vazio');
  casos += 1;
  afirmarIgual(0, vazio.selectionStart, 'com o cursor no início');
  casos += 1;

  const estavel = campo('111.444.777-35', 14);
  mascararCampoDeCpf(estavel);
  afirmarIgual(14, estavel.selectionStart, 'quando o valor já está formatado, o cursor não se mexe');
  casos += 1;

  return casos;
}
