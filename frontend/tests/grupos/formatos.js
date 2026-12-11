import { centavosDe, reais } from '../../public/app/formato/dinheiro.js';
import {
  dataBr, diaDeHoje, mesAnterior, mesCurto, mesDaData, mesPorExtenso, mesSeguinte, ultimosMeses,
} from '../../public/app/formato/datas.js';
import { afirmarIgual } from '../assertivas.js';

/** Dinheiro: a API fala em centavos inteiros; a tela fala em reais. */
export function testeDinheiro() {
  let casos = 0;

  const formatos = [
    [0, 'R$ 0,00'], [5, 'R$ 0,05'], [4500, 'R$ 45,00'], [4550, 'R$ 45,50'],
    [123456, 'R$ 1.234,56'], [100000000, 'R$ 1.000.000,00'],
  ];

  formatos.forEach(([centavos, texto]) => {
    afirmarIgual(texto, reais(centavos), `${centavos} centavos vira ${texto}`);
    casos += 1;
  });

  afirmarIgual('R$ 0,00', reais(null), 'valor ausente é mostrado como zero');
  casos += 1;

  const leituras = [
    ['45', 4500], ['45,5', 4550], ['45,50', 4550], ['45.50', 4550], ['R$ 45,00', 4500],
    ['1.234,56', 123456], [' 80 ', 8000], ['0,05', 5], ['1234', 123400],
  ];

  leituras.forEach(([texto, centavos]) => {
    afirmarIgual(centavos, centavosDe(texto), `"${texto}" é lido como ${centavos} centavos`);
    casos += 1;
  });

  ['', 'abc', '45,123', '-10', '4,5,0', null, undefined].forEach((ruim) => {
    afirmarIgual(null, centavosDe(ruim), `"${ruim}" não é um valor em reais`);
    casos += 1;
  });

  return casos;
}

/** Datas: a API fala AAAA-MM-DD e AAAA-MM; a tela fala como a gente fala. */
export function testeDatas() {
  let casos = 0;

  afirmarIgual('10/12/2026', dataBr('2026-12-10'), 'data vira dia/mês/ano');
  casos += 1;
  afirmarIgual('', dataBr(null), 'data ausente vira texto vazio');
  casos += 1;
  afirmarIgual('', dataBr('ontem'), 'e texto que não é data também');
  casos += 1;

  afirmarIgual('dezembro de 2026', mesPorExtenso('2026-12'), 'mês por extenso');
  casos += 1;
  afirmarIgual('março de 2027', mesPorExtenso('2027-03'), 'mês por extenso com acento');
  casos += 1;
  afirmarIgual('dez/2026', mesCurto('2026-12'), 'mês curto para listas');
  casos += 1;
  afirmarIgual('', mesPorExtenso('2026-13'), 'mês que não existe vira texto vazio');
  casos += 1;

  afirmarIgual('2026-12', mesDaData('2026-12-10'), 'tira o mês de uma data');
  casos += 1;
  afirmarIgual('2026-11', mesAnterior('2026-12'), 'mês anterior');
  casos += 1;
  afirmarIgual('2025-12', mesAnterior('2026-01'), 'anterior a janeiro vira o ano');
  casos += 1;
  afirmarIgual('2027-01', mesSeguinte('2026-12'), 'seguinte a dezembro vira o ano');
  casos += 1;
  afirmarIgual(
    ['2027-01', '2026-12', '2026-11', '2026-10'],
    ultimosMeses('2027-01', 4),
    'lista de meses, do mais novo para o mais antigo',
  );
  casos += 1;

  afirmarIgual('2026-03-05', diaDeHoje(new Date(2026, 2, 5, 23, 59)), 'o dia de hoje sai no fuso do navegador, com zeros');
  casos += 1;

  return casos;
}
