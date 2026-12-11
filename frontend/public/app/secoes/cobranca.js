import { el, trocar } from '../base/dom.js';
import { mesPorExtenso } from '../formato/datas.js';
import { reais } from '../formato/dinheiro.js';
import { filtrarParcelas, recadoDoLancamento, resumoDoMes } from '../regras/cobranca.js';
import { calendario, eloDaFicha, linhaDaParcela, tentar } from './pecas.js';

/**
 * A cobrança de um mês: lançar as mensalidades de quem é sócio ativo e dar
 * baixa, uma depois da outra, sem sair da lista.
 */

const FILTROS = [
  ['todas', 'Todas'],
  ['vencida', 'Vencidas'],
  ['a_vencer', 'A vencer'],
  ['paga', 'Pagas'],
];

export function criarCobranca({ servidor, avisar, aoMudar, aoIr }) {
  const elemento = el('div', { classe: 'cobranca' });

  // O filtro é da seção: continua valendo quando a lista é buscada de novo.
  let estado = 'todas';
  let aberto = null;
  let visita = 0;

  function total(rotulo, centavos, classe = '') {
    return el('div', { classe: `total ${classe}`.trim() },
      el('dt', { texto: rotulo }),
      el('dd', { texto: reais(centavos) }));
  }

  function desenhar() {
    const { competencia, parcelas, onde } = aberto;
    const resumo = resumoDoMes(parcelas);
    const visiveis = filtrarParcelas(parcelas, estado);

    const mexer = (acao, sucesso) => async () => {
      const certo = await tentar({ acao, avisar, sucesso });

      if (certo) {
        aoMudar();
      }
    };

    const lancar = async () => {
      let resultado = null;

      const certo = await tentar({
        acao: async () => {
          resultado = await servidor.lancar(competencia);
        },
        avisar,
      });

      if (certo) {
        avisar(recadoDoLancamento(resultado), 'bom');
        aoMudar();
      }
    };

    const lista = parcelas.length === 0
      ? el('p', {
        classe: 'bloco__vazio',
        texto: `Nenhuma mensalidade lançada em ${mesPorExtenso(competencia)}. Use "Lançar mensalidades" para criar as dos sócios ativos.`,
      })
      : visiveis.length === 0
        ? el('p', { classe: 'bloco__vazio', texto: 'Nenhuma mensalidade neste filtro.' })
        : el('ul', { classe: 'parcelas' }, visiveis.map((parcela) => linhaDaParcela(parcela, {
          quem: eloDaFicha({ pessoa: parcela.pessoa_id, nome: parcela.pessoa_nome, matricula: parcela.matricula, aoIr }),
          aoBaixar: (item, forma) => mexer(() => servidor.baixar(item.id, { forma }), 'Baixa registrada.')(),
          aoEstornar: (item) => mexer(() => servidor.estornar(item.id), 'Baixa estornada.')(),
          aoCancelar: (item) => mexer(() => servidor.cancelar(item.id), 'Lançamento cancelado.')(),
        })));

    trocar(elemento,
      el('header', { classe: 'secao__topo' },
        calendario({ titulo: 'Cobrança de', mes: competencia, onde, aoIr }),
        el('button', {
          type: 'button',
          classe: 'botao botao--principal cobranca__lancar',
          texto: 'Lançar mensalidades',
          ao: { click: lancar },
        })),
      el('p', {
        classe: 'bloco__nota',
        texto: 'O lançamento cria a mensalidade do mês para cada sócio ativo. Repetir não duplica: quem já tem a do mês fica como está.',
      }),
      el('dl', { classe: 'totais' },
        total('Previsto', resumo.previsto_centavos),
        total('Recebido', resumo.recebido_centavos, 'cobranca__recebido'),
        total('Em aberto', resumo.aberto_centavos, 'cobranca__aberto')),
      el('div', { classe: 'quadro__filtros', role: 'group', 'aria-label': 'Filtrar mensalidades por estado' },
        FILTROS.map(([codigo, rotulo]) => el('button', {
          type: 'button',
          classe: 'filtro cobranca__filtro',
          dados: { estado: codigo },
          'aria-pressed': String(estado === codigo),
          ao: {
            click: () => {
              estado = codigo;
              desenhar();
            },
          },
        }, rotulo, el('span', { classe: 'filtro__conta', texto: resumo[codigo] })))),
      lista);
  }

  /** Mostra o mês do endereço; sem mês, o mês atual segundo a API. */
  async function abrir({ onde }) {
    visita += 1;

    const estaVisita = visita;

    if (aberto === null) {
      trocar(elemento, el('p', { classe: 'bloco__vazio', texto: 'Abrindo a cobrança…' }));
    }

    let resposta = null;

    const certo = await tentar({
      acao: async () => {
        resposta = await servidor.parcelasDoMes(onde.mes);
      },
      avisar,
    });

    if (!certo || estaVisita !== visita) {
      return;
    }

    aberto = { competencia: resposta.competencia, parcelas: resposta.parcelas, onde };
    desenhar();
  }

  return { elemento, abrir };
}
