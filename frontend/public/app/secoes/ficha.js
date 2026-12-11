import { campo, lerCampos, mostrarErros } from '../base/campos.js';
import { botaoQueConfirma, el, trocar } from '../base/dom.js';
import { formatarCpf, mascararCampoDeCpf } from '../formato/cpf.js';
import { dataBr } from '../formato/datas.js';
import { reais } from '../formato/dinheiro.js';
import { validarAdesao } from '../regras/adesao.js';
import { validarPessoa } from '../regras/pessoa.js';
import { numeroDeMatricula, resumoDaDivida } from '../regras/situacao.js';
import { carimbo, linhaDaParcela, tentar } from './pecas.js';

/**
 * A ficha de uma pessoa: dados pessoais, adesão e mensalidades, na mesma
 * folha. Também é aqui que se cadastra alguém novo.
 *
 * `aoMudar(pessoa)` avisa quem montou a tela de que algo foi gravado e diz
 * qual ficha deve ficar aberta (id, ou null depois de uma exclusão).
 */
export function criarFicha({ servidor, hoje, avisar, aoMudar }) {
  const elemento = el('div', { classe: 'ficha' });

  // Mensalidades já buscadas, para não piscar "Carregando" a cada baixa.
  const guardadas = { pessoa: null, parcelas: [] };
  let visita = 0;

  function bloco(titulo, ...conteudo) {
    return el('section', { classe: 'bloco' }, el('h3', { classe: 'bloco__titulo', texto: titulo }), conteudo);
  }

  function formularioDaPessoa(pessoa) {
    const nova = pessoa === null;
    const campos = [
      campo({ rotulo: 'Nome completo', nome: 'nome', valor: pessoa?.nome, maxlength: 120, autocomplete: 'off' }),
      campo({
        rotulo: 'CPF', nome: 'cpf', valor: formatarCpf(pessoa?.cpf), inputmode: 'numeric', maxlength: 14, autocomplete: 'off',
      }),
      campo({ rotulo: 'RG', nome: 'rg', valor: pessoa?.rg, maxlength: 20, autocomplete: 'off' }),
      campo({ rotulo: 'Nome da genitora', nome: 'nome_genitora', valor: pessoa?.nome_genitora, maxlength: 120, autocomplete: 'off' }),
    ];

    const cpf = campos[1].entrada;
    cpf.addEventListener('input', () => mascararCampoDeCpf(cpf));

    async function gravar(evento) {
      evento.preventDefault();

      const dados = lerCampos(campos);

      if (mostrarErros(campos, validarPessoa(dados))) {
        return;
      }

      let gravada = pessoa;

      const certo = await tentar({
        acao: async () => {
          gravada = nova ? await servidor.cadastrar(dados) : await servidor.corrigir(pessoa.id, dados);
        },
        avisar,
        campos,
        sucesso: nova ? 'Pessoa cadastrada.' : 'Dados pessoais atualizados.',
      });

      if (certo) {
        aoMudar(gravada.id);
      }
    }

    return el('form', { classe: 'formulario', novalidate: true, ao: { submit: gravar } },
      el('div', { classe: 'formulario__campos' }, campos.map((item) => item.elemento)),
      el('div', { classe: 'formulario__acoes' },
        el('button', { type: 'submit', classe: 'botao botao--principal', texto: nova ? 'Cadastrar pessoa' : 'Salvar dados' }),
        !nova && botaoQueConfirma({
          rotulo: 'Excluir pessoa',
          pergunta: 'Excluir de vez?',
          aoConfirmar: async () => {
            const certo = await tentar({ acao: () => servidor.excluir(pessoa.id), avisar, sucesso: 'Pessoa excluída do quadro.' });

            if (certo) {
              aoMudar(null);
            }
          },
        })));
  }

  function formularioDaAdesao(pessoa, planos) {
    const adesao = pessoa.adesao;
    const troca = adesao !== null;

    const campos = [
      campo({
        rotulo: 'Plano',
        nome: 'plano_id',
        valor: adesao?.plano_id ?? '',
        opcoes: [['', 'Escolha…'], ...planos.map((plano) => [plano.id, `${plano.nome} — ${reais(plano.valor_centavos)}`])],
      }),
      campo({
        rotulo: 'Dia do vencimento',
        nome: 'dia_vencimento',
        tipo: 'number',
        valor: adesao?.dia_vencimento ?? 10,
        min: 1,
        max: 28,
        dica: 'De 1 a 28, para existir em todo mês.',
      }),
      // Matrícula e data de adesão não mudam depois de criadas.
      !troca && campo({ rotulo: 'Sócio desde', nome: 'desde', tipo: 'date', valor: hoje, max: hoje }),
      campo({ rotulo: 'E-mail (opcional)', nome: 'email', tipo: 'email', valor: adesao?.email ?? '', maxlength: 120, autocomplete: 'off' }),
    ].filter(Boolean);

    async function gravar(evento) {
      evento.preventDefault();

      const dados = lerCampos(campos);

      if (mostrarErros(campos, validarAdesao(dados, hoje))) {
        return;
      }

      const certo = await tentar({
        acao: () => servidor.aderir(pessoa.id, dados),
        avisar,
        campos,
        sucesso: troca ? 'Condições da adesão atualizadas.' : 'Adesão registrada. A matrícula já está na ficha.',
      });

      if (certo) {
        aoMudar(pessoa.id);
      }
    }

    return el('form', { classe: 'formulario', novalidate: true, ao: { submit: gravar } },
      el('div', { classe: 'formulario__campos' }, campos.map((item) => item.elemento)),
      el('div', { classe: 'formulario__acoes' },
        el('button', { type: 'submit', classe: 'botao botao--principal', texto: troca ? 'Salvar condições' : 'Registrar adesão' })));
  }

  function par(termo, valor, largo = false) {
    return el('div', { classe: largo ? 'dados__par dados__par--largo' : 'dados__par' }, el('dt', { texto: termo }), el('dd', { texto: valor }));
  }

  function blocoDaAdesao(pessoa, planos) {
    const adesao = pessoa.adesao;

    if (adesao === null) {
      return bloco('Adesão',
        el('p', { classe: 'bloco__nota', texto: 'Esta pessoa ainda não é sócia. Escolha o plano e o dia de vencimento para abrir a matrícula.' }),
        planos.length === 0
          ? el('p', { classe: 'bloco__vazio', texto: 'Não há planos no catálogo. Cadastre um na aba Planos.' })
          : formularioDaAdesao(pessoa, planos));
    }

    const dados = el('dl', { classe: 'dados' },
      par('Matrícula', numeroDeMatricula(adesao.matricula)),
      par('Plano', adesao.plano_nome),
      par('Mensalidade', reais(adesao.valor_centavos)),
      par('Vencimento', `todo dia ${adesao.dia_vencimento}`),
      par('Sócio desde', dataBr(adesao.desde)),
      par('E-mail', adesao.email ?? 'não informado', true));

    const mexer = (acao, sucesso) => async () => {
      const certo = await tentar({ acao: () => acao(pessoa.id), avisar, sucesso });

      if (certo) {
        aoMudar(pessoa.id);
      }
    };

    if (adesao.desligada_em !== null) {
      return bloco('Adesão',
        el('p', {
          classe: 'bloco__nota',
          texto: `Desligado em ${dataBr(adesao.desligada_em)}. A matrícula fica guardada e volta a valer se o sócio for readmitido.`,
        }),
        dados,
        el('div', { classe: 'formulario__acoes' },
          el('button', {
            type: 'button',
            classe: 'botao botao--principal',
            texto: 'Readmitir sócio',
            ao: { click: mexer(servidor.readmitir, 'Sócio readmitido.') },
          })));
    }

    return bloco('Adesão',
      dados,
      el('details', { classe: 'recolhido' },
        el('summary', { texto: 'Trocar plano, vencimento ou e-mail' }),
        formularioDaAdesao(pessoa, planos)),
      el('div', { classe: 'formulario__acoes' },
        botaoQueConfirma({
          rotulo: 'Desligar sócio',
          pergunta: 'Desligar mesmo?',
          aoConfirmar: mexer(servidor.desligar, 'Sócio desligado. Novas mensalidades não serão lançadas para ele.'),
        })));
  }

  function listaDeParcelas(pessoa, parcelas) {
    if (parcelas.length === 0) {
      return el('p', {
        classe: 'bloco__vazio',
        texto: 'Nenhuma mensalidade lançada para este sócio. O lançamento do mês é feito na aba Cobrança.',
      });
    }

    const mexer = (acao, sucesso) => async () => {
      const certo = await tentar({ acao, avisar, sucesso });

      if (certo) {
        aoMudar(pessoa.id);
      }
    };

    return el('ul', { classe: 'parcelas' }, parcelas.map((parcela) => linhaDaParcela(parcela, {
      aoBaixar: (item, forma) => mexer(() => servidor.baixar(item.id, { forma }), 'Baixa registrada.')(),
      aoEstornar: (item) => mexer(() => servidor.estornar(item.id), 'Baixa estornada.')(),
      aoCancelar: (item) => mexer(() => servidor.cancelar(item.id), 'Lançamento cancelado.')(),
    })));
  }

  function desenharPessoa(pessoa, planos) {
    const adesao = pessoa.adesao;
    const divida = resumoDaDivida(pessoa.situacao);
    const mensalidades = el('div', { classe: 'bloco__corpo' });

    const temGuardadas = guardadas.pessoa === pessoa.id;

    trocar(mensalidades, temGuardadas
      ? listaDeParcelas(pessoa, guardadas.parcelas)
      : el('p', { classe: 'bloco__vazio', texto: 'Carregando mensalidades…' }));

    trocar(elemento,
      el('header', { classe: 'ficha__topo' },
        el('div', {},
          el('p', {
            classe: 'ficha__sobre',
            texto: adesao === null ? 'Pessoa cadastrada' : `Sócio ${numeroDeMatricula(adesao.matricula)} · ${adesao.plano_nome}`,
          }),
          el('h2', { classe: 'ficha__nome', texto: pessoa.nome }),
          divida !== '' && el('p', { classe: 'ficha__divida', texto: `Este sócio ${divida}.` })),
        carimbo(pessoa.situacao.codigo, true)),
      bloco('Dados pessoais', formularioDaPessoa(pessoa)),
      blocoDaAdesao(pessoa, planos),
      adesao !== null && bloco('Mensalidades', mensalidades));

    return mensalidades;
  }

  /**
   * Mostra a ficha pedida no endereço: ninguém (convite), "nova" (cadastro
   * em branco) ou a pessoa com aquele id.
   */
  async function abrir({ fichas, planos, onde }) {
    visita += 1;

    const estaVisita = visita;

    if (onde.pessoa === null) {
      trocar(elemento, el('div', { classe: 'ficha__convite' },
        el('h2', { classe: 'ficha__nome', texto: 'Nenhuma ficha aberta' }),
        el('p', { texto: 'Escolha uma pessoa no quadro ao lado para ver os dados, a adesão e as mensalidades.' }),
        el('p', { texto: 'Para cadastrar alguém, use o botão "Nova pessoa".' })));

      return;
    }

    if (onde.pessoa === 'nova') {
      trocar(elemento,
        el('header', { classe: 'ficha__topo' },
          el('div', {},
            el('p', { classe: 'ficha__sobre', texto: 'Cadastro' }),
            el('h2', { classe: 'ficha__nome', texto: 'Nova pessoa' }))),
        bloco('Dados pessoais',
          el('p', { classe: 'bloco__nota', texto: 'Primeiro o cadastro; a adesão a um plano vem depois, nesta mesma ficha.' }),
          formularioDaPessoa(null)));

      return;
    }

    const pessoa = fichas.find((ficha) => ficha.id === onde.pessoa);

    if (pessoa === undefined) {
      trocar(elemento, el('div', { classe: 'ficha__convite' },
        el('h2', { classe: 'ficha__nome', texto: 'Ficha não encontrada' }),
        el('p', { texto: 'Esta pessoa não está no quadro. Ela pode ter sido excluída.' })));

      return;
    }

    const mensalidades = desenharPessoa(pessoa, planos);

    if (pessoa.adesao === null) {
      return;
    }

    let parcelas = [];

    const certo = await tentar({
      acao: async () => {
        parcelas = await servidor.parcelasDaPessoa(pessoa.id);
      },
      avisar,
    });

    // Se outra ficha foi aberta enquanto a resposta vinha, esta já não interessa.
    if (!certo || estaVisita !== visita) {
      return;
    }

    guardadas.pessoa = pessoa.id;
    guardadas.parcelas = parcelas;
    trocar(mensalidades, listaDeParcelas(pessoa, parcelas));
  }

  return { elemento, abrir };
}
