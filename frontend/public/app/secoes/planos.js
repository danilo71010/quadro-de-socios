import { campo, lerCampos, mostrarErros } from '../base/campos.js';
import { botaoQueConfirma, el, trocar } from '../base/dom.js';
import { reais } from '../formato/dinheiro.js';
import { lerPlano, validarPlano, valorParaCampo } from '../regras/plano.js';
import { tentar } from './pecas.js';

/**
 * O catálogo de planos: uma etiqueta por plano, com o valor mensal e quantos
 * sócios estão nele. Dá para criar, alterar e excluir (se ninguém usa).
 */

function quantosSocios(socios) {
  if (socios === 0) {
    return 'nenhum sócio';
  }

  return socios === 1 ? '1 sócio' : `${socios} sócios`;
}

export function criarPlanos({ servidor, avisar, aoMudar }) {
  const lista = el('div', { classe: 'planos' });

  let catalogo = [];
  let editando = null;

  function camposDoPlano(plano = null) {
    return [
      campo({ rotulo: 'Nome do plano', nome: 'nome', valor: plano?.nome, maxlength: 60, autocomplete: 'off' }),
      campo({
        rotulo: 'Valor mensal (R$)',
        nome: 'valor_centavos',
        valor: plano === null ? '' : valorParaCampo(plano.valor_centavos),
        inputmode: 'decimal',
        autocomplete: 'off',
        dica: 'Em reais, como 45,00.',
      }),
    ];
  }

  /** Confere o formulário, chama a API e avisa. Devolve true quando gravou. */
  async function gravar(campos, acao, sucesso) {
    const dados = lerCampos(campos);

    if (mostrarErros(campos, validarPlano(dados))) {
      return false;
    }

    return tentar({ acao: () => acao(lerPlano(dados)), avisar, campos, sucesso });
  }

  function etiquetaEmEdicao(plano) {
    const campos = camposDoPlano(plano);

    const salvar = async (evento) => {
      evento.preventDefault();

      if (await gravar(campos, (dados) => servidor.alterarPlano(plano.id, dados), 'Plano alterado.')) {
        editando = null;
        aoMudar();
      }
    };

    return el('article', { classe: 'plano plano--editando' },
      el('form', { classe: 'formulario', novalidate: true, ao: { submit: salvar } },
        campos.map((item) => item.elemento),
        el('div', { classe: 'formulario__acoes' },
          el('button', { type: 'submit', classe: 'botao botao--principal', texto: 'Salvar' }),
          el('button', {
            type: 'button',
            classe: 'botao botao--discreto',
            texto: 'Desistir',
            ao: {
              click: () => {
                editando = null;
                desenhar();
              },
            },
          }))));
  }

  function etiqueta(plano) {
    if (plano.id === editando) {
      return etiquetaEmEdicao(plano);
    }

    return el('article', { classe: 'plano' },
      el('h3', { classe: 'plano__nome', texto: plano.nome }),
      el('p', { classe: 'plano__valor' }, reais(plano.valor_centavos), el('span', { classe: 'plano__periodo', texto: ' por mês' })),
      el('p', { classe: 'plano__socios', texto: quantosSocios(plano.socios) }),
      el('div', { classe: 'plano__acoes' },
        el('button', {
          type: 'button',
          classe: 'botao botao--discreto',
          texto: 'Alterar',
          ao: {
            click: () => {
              editando = plano.id;
              desenhar();
            },
          },
        }),
        botaoQueConfirma({
          rotulo: 'Excluir',
          pergunta: 'Excluir o plano?',
          classe: 'botao botao--discreto botao--perigo',
          aoConfirmar: async () => {
            if (await tentar({ acao: () => servidor.excluirPlano(plano.id), avisar, sucesso: 'Plano excluído.' })) {
              aoMudar();
            }
          },
        })));
  }

  function desenhar() {
    trocar(lista, catalogo.length === 0
      ? el('p', { classe: 'bloco__vazio', texto: 'O catálogo está vazio. Crie o primeiro plano logo abaixo.' })
      : catalogo.map(etiqueta));
  }

  // O formulário de plano novo nasce uma vez: redesenhar o catálogo não apaga
  // o que estiver sendo digitado nele.
  const novos = camposDoPlano();

  const criar = async (evento) => {
    evento.preventDefault();

    if (await gravar(novos, (dados) => servidor.criarPlano(dados), 'Plano criado.')) {
      novos.forEach((item) => {
        item.entrada.value = '';
      });
      aoMudar();
    }
  };

  const elemento = el('div', { classe: 'secao' },
    el('header', { classe: 'secao__topo' },
      el('h2', { classe: 'secao__titulo', texto: 'Catálogo de planos' })),
    el('p', {
      classe: 'bloco__nota',
      texto: 'Cada sócio adere a um plano. Mudar o valor aqui vale para as próximas mensalidades lançadas; as já lançadas ficam como estão.',
    }),
    lista,
    el('section', { classe: 'bloco' },
      el('h3', { classe: 'bloco__titulo', texto: 'Novo plano' }),
      el('form', { classe: 'formulario plano-novo', novalidate: true, ao: { submit: criar } },
        el('div', { classe: 'formulario__campos' }, novos.map((item) => item.elemento)),
        el('div', { classe: 'formulario__acoes' },
          el('button', { type: 'submit', classe: 'botao botao--principal', texto: 'Criar plano' })))));

  function abrir({ planos }) {
    catalogo = planos;

    // Se o plano em edição saiu do catálogo, não há mais o que editar.
    if (!catalogo.some((plano) => plano.id === editando)) {
      editando = null;
    }

    desenhar();
  }

  return { elemento, abrir };
}
