/**
 * Datas na tela. A API fala "AAAA-MM-DD" (dia) e "AAAA-MM" (mês de
 * competência), sempre como texto. Aqui as contas são feitas no próprio
 * texto: passar por Date mudaria o dia conforme o fuso do navegador.
 */

const MESES = [
  'janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho',
  'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro',
];

const DIA = /^(\d{4})-(\d{2})-(\d{2})$/;
const MES = /^(\d{4})-(0[1-9]|1[0-2])$/;

export function dataBr(dia) {
  const partes = DIA.exec(String(dia ?? ''));

  return partes === null ? '' : `${partes[3]}/${partes[2]}/${partes[1]}`;
}

export function mesValido(mes) {
  return MES.test(String(mes ?? ''));
}

export function mesPorExtenso(mes) {
  const partes = MES.exec(String(mes ?? ''));

  return partes === null ? '' : `${MESES[Number(partes[2]) - 1]} de ${partes[1]}`;
}

export function mesCurto(mes) {
  const partes = MES.exec(String(mes ?? ''));

  return partes === null ? '' : `${MESES[Number(partes[2]) - 1].slice(0, 3)}/${partes[1]}`;
}

export function mesDaData(dia) {
  return String(dia ?? '').slice(0, 7);
}

function deslocar(mes, quantos) {
  const [ano, numero] = mes.split('-').map(Number);
  const contado = ano * 12 + (numero - 1) + quantos;

  return `${Math.floor(contado / 12)}-${String((contado % 12) + 1).padStart(2, '0')}`;
}

export function mesAnterior(mes) {
  return deslocar(mes, -1);
}

export function mesSeguinte(mes) {
  return deslocar(mes, 1);
}

/** Os últimos `quantos` meses, do mais novo para o mais antigo, a partir de `mes`. */
export function ultimosMeses(mes, quantos) {
  return Array.from({ length: quantos }, (_, indice) => deslocar(mes, -indice));
}

/** O dia de hoje no relógio do navegador, no formato da API. */
export function diaDeHoje(agora = new Date()) {
  const dois = (numero) => String(numero).padStart(2, '0');

  return `${agora.getFullYear()}-${dois(agora.getMonth() + 1)}-${dois(agora.getDate())}`;
}
