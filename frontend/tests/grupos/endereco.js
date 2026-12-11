import { lerEndereco, montarEndereco } from '../../public/app/base/endereco.js';
import { afirmarIgual } from '../assertivas.js';

/**
 * O que está aberto fica na barra de endereços (?aba=, ?pessoa=, ?mes=),
 * para o botão de voltar e o recarregar da página funcionarem.
 */
export function testeEndereco() {
  let casos = 0;

  afirmarIgual({ aba: 'ficha', pessoa: null, mes: null }, lerEndereco(''), 'sem nada, abre a ficha vazia');
  casos += 1;
  afirmarIgual({ aba: 'ficha', pessoa: 7, mes: null }, lerEndereco('?pessoa=7'), 'lê a pessoa aberta');
  casos += 1;
  afirmarIgual({ aba: 'ficha', pessoa: 'nova', mes: null }, lerEndereco('?pessoa=nova'), '"nova" abre o cadastro em branco');
  casos += 1;
  afirmarIgual(
    { aba: 'cobranca', pessoa: 7, mes: '2026-11' },
    lerEndereco('?aba=cobranca&pessoa=7&mes=2026-11'),
    'lê aba, pessoa e mês juntos',
  );
  casos += 1;

  const estranhos = [
    ['?aba=segredos', 'aba que não existe'],
    ['?pessoa=abc', 'pessoa que não é número'],
    ['?pessoa=-3', 'pessoa negativa'],
    ['?pessoa=0', 'pessoa zero'],
    ['?pessoa=1.5', 'pessoa com casa decimal'],
    ['?mes=2026-13', 'mês que não existe'],
    ['?mes=dezembro', 'mês por extenso'],
  ];

  estranhos.forEach(([busca, descricao]) => {
    afirmarIgual({ aba: 'ficha', pessoa: null, mes: null }, lerEndereco(busca), `${descricao} é ignorado`);
    casos += 1;
  });

  afirmarIgual('', montarEndereco({ aba: 'ficha', pessoa: null, mes: null }), 'o padrão não suja o endereço');
  casos += 1;
  afirmarIgual('?pessoa=7', montarEndereco({ aba: 'ficha', pessoa: 7, mes: null }), 'escreve a pessoa aberta');
  casos += 1;
  afirmarIgual('?pessoa=nova', montarEndereco({ aba: 'ficha', pessoa: 'nova' }), 'escreve o cadastro em branco');
  casos += 1;
  afirmarIgual(
    '?aba=cobranca&pessoa=7&mes=2026-11',
    montarEndereco({ aba: 'cobranca', pessoa: 7, mes: '2026-11' }),
    'escreve tudo, sempre na mesma ordem',
  );
  casos += 1;
  afirmarIgual('?aba=balanco', montarEndereco({ aba: 'balanco' }), 'campos ausentes ficam de fora');
  casos += 1;

  const ida = { aba: 'planos', pessoa: 12, mes: '2027-01' };
  afirmarIgual(ida, lerEndereco(montarEndereco(ida)), 'o que foi escrito é lido de volta igual');
  casos += 1;

  return casos;
}
