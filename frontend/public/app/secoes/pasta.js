import { el, trocar } from '../base/dom.js';

/**
 * A pasta: a coluna da direita, com abas de fichário. Cada aba é um endereço
 * (?aba=...), então dá para abrir em outra janela e voltar com o navegador.
 *
 * abas: [['ficha', 'Ficha'], ['cobranca', 'Cobrança'], ...]
 */
export function criarPasta({ abas, enderecoDaAba, aoTrocar }) {
  const folha = el('div', { classe: 'pasta__folha', role: 'tabpanel', tabindex: '0' });

  const orelhas = abas.map(([codigo, rotulo]) => ({
    codigo,
    elo: el('a', {
      classe: 'pasta__aba',
      role: 'tab',
      id: `aba-${codigo}`,
      texto: rotulo,
      ao: {
        click: (evento) => {
          if (evento.ctrlKey || evento.metaKey || evento.shiftKey || (evento.button ?? 0) !== 0) {
            return;
          }

          evento.preventDefault();
          aoTrocar(codigo);
        },
      },
    }),
  }));

  const elemento = el('section', { classe: 'pasta', 'aria-label': 'Pasta da secretaria' },
    el('nav', { classe: 'pasta__abas', role: 'tablist', 'aria-label': 'Seções da secretaria' }, orelhas.map((orelha) => orelha.elo)),
    folha);

  /** Marca a aba aberta e põe o conteúdo dela na folha. */
  function mostrar(aberta, conteudo) {
    orelhas.forEach(({ codigo, elo }) => {
      elo.setAttribute('href', enderecoDaAba(codigo) || '.');
      elo.setAttribute('aria-selected', String(codigo === aberta));
    });

    folha.setAttribute('aria-labelledby', `aba-${aberta}`);

    if (folha.firstChild !== conteudo) {
      trocar(folha, conteudo);
    }
  }

  return { elemento, mostrar };
}
