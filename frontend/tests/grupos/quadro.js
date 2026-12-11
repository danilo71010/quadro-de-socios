import { usarDocumento } from '../../public/app/base/dom.js';
import { criarQuadro } from '../../public/app/secoes/quadro.js';
import { afirmarContem, afirmarIgual } from '../assertivas.js';
import { achar, comClasse, documentoFalso } from '../documentoFalso.js';

function ficha(id, nome, codigo, extras = {}) {
  return {
    id,
    nome,
    cpf: '11144477735',
    rg: 'MG-1234',
    nome_genitora: 'Ana Lima',
    adesao: codigo === 'sem_adesao' ? null : {
      matricula: id,
      plano_nome: 'Individual',
      valor_centavos: 4500,
      dia_vencimento: 10,
      desligada_em: codigo === 'desligado' ? '2026-10-01' : null,
    },
    situacao: { codigo, parcelas_vencidas: 0, devido_centavos: 0, ...extras },
  };
}

const FICHAS = [
  ficha(1, 'Ana Clara', 'em_dia'),
  ficha(2, 'José Antônio', 'atrasado', { parcelas_vencidas: 2, devido_centavos: 9000 }),
  ficha(3, 'Íris Conceição', 'desligado'),
  ficha(4, 'Zeca Prado', 'sem_adesao'),
];

/**
 * O quadro: um cartão por pessoa, sempre à vista, com filtro por situação e
 * busca. Roda sobre o documento falso, então vale para a tela de verdade.
 */
export function testeQuadro() {
  let casos = 0;

  usarDocumento(documentoFalso());

  const abertos = [];
  let novas = 0;
  const quadro = criarQuadro({ aoAbrir: (id) => abertos.push(id), aoNova: () => { novas += 1; } });

  const cartoes = () => comClasse(quadro.elemento, 'cartao');
  const filtro = (situacao) => achar(quadro.elemento, (e) => e.getAttribute('data-situacao') === situacao)[0];

  quadro.mostrar([], null);
  afirmarIgual(0, cartoes().length, 'sem pessoas não há cartões');
  casos += 1;
  afirmarContem('Ninguém cadastrado ainda', quadro.elemento.textContent, 'e o quadro convida a cadastrar');
  casos += 1;

  quadro.mostrar(FICHAS, 2);
  afirmarIgual(4, cartoes().length, 'um cartão por pessoa');
  casos += 1;

  // O quadro mostra em ordem alfabética: Ana, Íris, José, Zeca.
  const [ana, iris, jose, zeca] = cartoes();

  afirmarContem('Ana Clara', ana.textContent, 'o cartão mostra o nome');
  casos += 1;
  afirmarContem('111.444.777-35', ana.textContent, 'o CPF com máscara');
  casos += 1;
  afirmarContem('nº 0001', ana.textContent, 'a matrícula');
  casos += 1;
  afirmarContem('Individual', ana.textContent, 'o plano');
  casos += 1;
  afirmarContem('Em dia', ana.textContent, 'e o carimbo da situação');
  casos += 1;
  afirmarContem('deve R$ 90,00 (2 parcelas)', jose.textContent, 'quem deve mostra quanto');
  casos += 1;
  afirmarContem('Desligado', iris.textContent, 'desligado tem seu carimbo');
  casos += 1;
  afirmarContem('Sem adesão', zeca.textContent, 'e quem não aderiu também');
  casos += 1;
  afirmarIgual('?pessoa=2', jose.getAttribute('href'), 'o cartão é um endereço que dá para abrir em outra aba');
  casos += 1;

  afirmarIgual('true', jose.getAttribute('aria-current'), 'o cartão da pessoa aberta fica marcado');
  casos += 1;
  afirmarIgual(null, ana.getAttribute('aria-current'), 'e só ele');
  casos += 1;

  const clique = jose.disparar('click');
  afirmarIgual([2], abertos, 'clicar no cartão pede para abrir a ficha');
  casos += 1;
  afirmarIgual(true, clique.evitado, 'sem recarregar a página');
  casos += 1;

  const outraAba = ana.disparar('click', { ctrlKey: true });
  afirmarIgual([2], abertos, 'Ctrl+clique fica por conta do navegador');
  casos += 1;
  afirmarIgual(false, outraAba.evitado, 'que abre o endereço em outra aba');
  casos += 1;

  afirmarContem('4', filtro('todos').textContent, 'o filtro "todos" mostra o total');
  casos += 1;
  afirmarContem('1', filtro('atrasado').textContent, 'e cada situação, a sua contagem');
  casos += 1;
  afirmarIgual('true', filtro('todos').getAttribute('aria-pressed'), 'o filtro ativo começa em "todos"');
  casos += 1;

  filtro('atrasado').disparar('click');
  afirmarIgual(['José Antônio'], cartoes().map((c) => comClasse(c, 'cartao__nome')[0].textContent), 'filtrar deixa só a situação escolhida');
  casos += 1;
  afirmarIgual('true', filtro('atrasado').getAttribute('aria-pressed'), 'e marca o filtro escolhido');
  casos += 1;
  afirmarIgual('false', filtro('todos').getAttribute('aria-pressed'), 'desmarcando o anterior');
  casos += 1;

  filtro('todos').disparar('click');

  const busca = comClasse(quadro.elemento, 'quadro__busca')[0];
  busca.value = 'conceicao';
  busca.disparar('input');
  afirmarIgual(1, cartoes().length, 'a busca filtra enquanto se digita');
  casos += 1;
  afirmarContem('Íris Conceição', cartoes()[0].textContent, 'sem ligar para acento');
  casos += 1;

  busca.value = 'ninguém com esse nome';
  busca.disparar('input');
  afirmarIgual(0, cartoes().length, 'busca sem resultado esvazia a lista');
  casos += 1;
  afirmarContem('Nenhuma pessoa encontrada', quadro.elemento.textContent, 'e explica o motivo');
  casos += 1;

  quadro.mostrar([...FICHAS, ficha(5, 'Ninguém Com Esse Nome Silva', 'em_dia')], null);
  afirmarIgual(1, cartoes().length, 'filtro e busca continuam valendo quando a lista é recarregada');
  casos += 1;
  afirmarContem('5', filtro('todos').textContent, 'e as contagens acompanham');
  casos += 1;

  comClasse(quadro.elemento, 'quadro__nova')[0].disparar('click');
  afirmarIgual(1, novas, 'o botão de nova pessoa avisa quem montou o quadro');
  casos += 1;

  return casos;
}
