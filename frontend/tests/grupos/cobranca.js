import {
  descricaoDaParcela, filtrarParcelas, FORMAS, recadoDoLancamento, resumoDoMes, rotuloDaForma, rotuloDoEstado,
} from '../../public/app/regras/cobranca.js';
import { afirmarIgual } from '../assertivas.js';

function parcela(troca = {}) {
  return {
    id: 31,
    competencia: '2026-12',
    vencimento: '2026-12-10',
    valor_centavos: 4500,
    paga_em: null,
    forma: null,
    estado: 'a_vencer',
    ...troca,
  };
}

/** Como uma mensalidade é dita na tela: estado, forma de pagamento e datas. */
export function testeParcelas() {
  let casos = 0;

  afirmarIgual(['pix', 'dinheiro', 'cartao', 'boleto'], FORMAS.map(([codigo]) => codigo), 'as quatro formas aceitas pela API');
  casos += 1;
  afirmarIgual('Cartão', rotuloDaForma('cartao'), 'forma com rótulo acentuado');
  casos += 1;
  afirmarIgual('', rotuloDaForma('cheque'), 'forma desconhecida não ganha rótulo');
  casos += 1;

  afirmarIgual('Paga', rotuloDoEstado('paga'), 'rótulo de paga');
  casos += 1;
  afirmarIgual('Vencida', rotuloDoEstado('vencida'), 'rótulo de vencida');
  casos += 1;
  afirmarIgual('A vencer', rotuloDoEstado('a_vencer'), 'rótulo de a vencer');
  casos += 1;

  afirmarIgual('vence em 10/12/2026', descricaoDaParcela(parcela()), 'parcela em aberto diz quando vence');
  casos += 1;
  afirmarIgual(
    'venceu em 10/11/2026',
    descricaoDaParcela(parcela({ estado: 'vencida', vencimento: '2026-11-10' })),
    'parcela vencida diz quando venceu',
  );
  casos += 1;
  afirmarIgual(
    'paga em 05/12/2026 (Pix)',
    descricaoDaParcela(parcela({ estado: 'paga', paga_em: '2026-12-05', forma: 'pix' })),
    'parcela paga diz quando e como',
  );
  casos += 1;

  return casos;
}

/** A lista do mês: totais para o cabeçalho da cobrança e filtro por estado. */
export function testeCobrancaDoMes() {
  let casos = 0;

  const doMes = [
    parcela({ id: 1, estado: 'paga', paga_em: '2026-12-05', forma: 'pix', valor_centavos: 4500 }),
    parcela({ id: 2, estado: 'paga', paga_em: '2026-12-06', forma: 'boleto', valor_centavos: 8000 }),
    parcela({ id: 3, estado: 'vencida', vencimento: '2026-12-05', valor_centavos: 2500 }),
    parcela({ id: 4, estado: 'a_vencer', valor_centavos: 3000 }),
    parcela({ id: 5, estado: 'a_vencer', valor_centavos: 4500 }),
  ];

  afirmarIgual({
    todas: 5,
    paga: 2,
    vencida: 1,
    a_vencer: 2,
    previsto_centavos: 22500,
    recebido_centavos: 12500,
    aberto_centavos: 10000,
  }, resumoDoMes(doMes), 'soma o previsto, o recebido e o que falta, e conta por estado');
  casos += 1;

  afirmarIgual({
    todas: 0, paga: 0, vencida: 0, a_vencer: 0, previsto_centavos: 0, recebido_centavos: 0, aberto_centavos: 0,
  }, resumoDoMes([]), 'mês sem lançamento soma zero em tudo');
  casos += 1;

  afirmarIgual([1, 2, 3, 4, 5], filtrarParcelas(doMes, 'todas').map((item) => item.id), 'sem filtro, vêm todas');
  casos += 1;
  afirmarIgual([3], filtrarParcelas(doMes, 'vencida').map((item) => item.id), 'filtra as vencidas');
  casos += 1;
  afirmarIgual([4, 5], filtrarParcelas(doMes, 'a_vencer').map((item) => item.id), 'filtra as que ainda vão vencer');
  casos += 1;

  afirmarIgual(
    '3 mensalidades lançadas para dezembro de 2026.',
    recadoDoLancamento({ competencia: '2026-12', criadas: 3, existentes: 11 }),
    'recado do lançamento com novas mensalidades',
  );
  casos += 1;
  afirmarIgual(
    '1 mensalidade lançada para janeiro de 2027.',
    recadoDoLancamento({ competencia: '2027-01', criadas: 1, existentes: 0 }),
    'no singular quando é uma só',
  );
  casos += 1;
  afirmarIgual(
    'Nada a lançar: as 14 mensalidades de dezembro de 2026 já existiam.',
    recadoDoLancamento({ competencia: '2026-12', criadas: 0, existentes: 14 }),
    'lançar de novo não duplica, e o recado diz isso',
  );
  casos += 1;
  afirmarIgual(
    'Nada a lançar: não há sócios ativos em dezembro de 2026.',
    recadoDoLancamento({ competencia: '2026-12', criadas: 0, existentes: 0 }),
    'e avisa quando não há para quem lançar',
  );
  casos += 1;

  return casos;
}
