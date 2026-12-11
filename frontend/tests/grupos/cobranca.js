import { descricaoDaParcela, FORMAS, rotuloDaForma, rotuloDoEstado } from '../../public/app/regras/cobranca.js';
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
