import { colunasDosMeses, fatiasDoQuadro, percentual, tamanhoDasBarras } from '../../public/app/regras/balanco.js';
import { lerPlano, validarPlano } from '../../public/app/regras/plano.js';
import { afirmarIgual } from '../assertivas.js';

/** O plano digitado na tela: valor em reais vira centavos antes de ir para a API. */
export function testeRegrasDoPlano() {
  let casos = 0;

  afirmarIgual({}, validarPlano({ nome: 'Individual', valor_centavos: '45,00' }), 'aceita nome e valor em reais');
  casos += 1;
  afirmarIgual({}, validarPlano({ nome: 'Oi', valor_centavos: '1' }), 'aceita o menor nome e o menor valor');
  casos += 1;
  afirmarIgual({}, validarPlano({ nome: 'Benemérito', valor_centavos: '10.000,00' }), 'aceita o maior valor');
  casos += 1;

  const recusas = [
    [{ nome: '' }, 'nome', 'O nome do plano é obrigatório.'],
    [{ nome: '   ' }, 'nome', 'O nome do plano é obrigatório.'],
    [{ nome: 'A' }, 'nome', 'O nome do plano deve ter entre 2 e 60 caracteres.'],
    [{ nome: 'a'.repeat(61) }, 'nome', 'O nome do plano deve ter entre 2 e 60 caracteres.'],
    [{ valor_centavos: '' }, 'valor_centavos', 'O valor mensal é obrigatório.'],
    [{ valor_centavos: 'quarenta' }, 'valor_centavos', 'Escreva o valor em reais, como 45,00.'],
    [{ valor_centavos: '0,99' }, 'valor_centavos', 'O valor mensal deve ficar entre R$ 1,00 e R$ 10.000,00.'],
    [{ valor_centavos: '10.000,01' }, 'valor_centavos', 'O valor mensal deve ficar entre R$ 1,00 e R$ 10.000,00.'],
  ];

  recusas.forEach(([troca, campo, mensagem]) => {
    afirmarIgual(
      { [campo]: mensagem },
      validarPlano({ nome: 'Individual', valor_centavos: '45,00', ...troca }),
      `${campo}: ${mensagem}`,
    );
    casos += 1;
  });

  afirmarIgual(
    { nome: 'Sócio Jovem', valor_centavos: 2550 },
    lerPlano({ nome: '  Sócio   Jovem ', valor_centavos: 'R$ 25,50' }),
    'o que vai para a API: nome sem espaços sobrando e valor em centavos',
  );
  casos += 1;

  return casos;
}

/** As contas do balanço que são só de tela: percentuais e tamanho das barras. */
export function testeBalanco() {
  let casos = 0;

  afirmarIgual(50, percentual(5000, 10000), 'metade é 50');
  casos += 1;
  afirmarIgual(29, percentual(18000, 63000), 'arredonda para o inteiro mais próximo');
  casos += 1;
  afirmarIgual(0, percentual(100, 0), 'total zero não divide: é 0');
  casos += 1;
  afirmarIgual(100, percentual(7000, 6000), 'e nunca passa de 100');
  casos += 1;

  const meses = [
    { competencia: '2026-10', previsto_centavos: 40000, recebido_centavos: 40000 },
    { competencia: '2026-11', previsto_centavos: 80000, recebido_centavos: 60000 },
    { competencia: '2026-12', previsto_centavos: 60000, recebido_centavos: 0 },
  ];

  afirmarIgual([
    { competencia: '2026-10', rotulo: 'out/2026', previsto: 50, recebido: 50, previsto_centavos: 40000, recebido_centavos: 40000 },
    { competencia: '2026-11', rotulo: 'nov/2026', previsto: 100, recebido: 75, previsto_centavos: 80000, recebido_centavos: 60000 },
    { competencia: '2026-12', rotulo: 'dez/2026', previsto: 75, recebido: 0, previsto_centavos: 60000, recebido_centavos: 0 },
  ], colunasDosMeses(meses), 'as colunas dos meses são medidas contra o maior valor do período');
  casos += 1;

  afirmarIgual(
    [0, 0],
    colunasDosMeses([{ competencia: '2026-12', previsto_centavos: 0, recebido_centavos: 0 }]).flatMap((c) => [c.previsto, c.recebido]),
    'período sem movimento tem colunas de altura zero, sem dividir por zero',
  );
  casos += 1;

  afirmarIgual([
    { codigo: 'em_dia', rotulo: 'Em dia', quantos: 9, parte: 56 },
    { codigo: 'atrasado', rotulo: 'Atrasados', quantos: 4, parte: 25 },
    { codigo: 'desligado', rotulo: 'Desligados', quantos: 1, parte: 6 },
    { codigo: 'sem_adesao', rotulo: 'Sem adesão', quantos: 2, parte: 13 },
  ], fatiasDoQuadro({ em_dia: 9, atrasado: 4, desligado: 1, sem_adesao: 2 }), 'as fatias do quadro social, em percentual do total de pessoas');
  casos += 1;

  afirmarIgual(
    [0, 0, 0, 0],
    fatiasDoQuadro({ em_dia: 0, atrasado: 0, desligado: 0, sem_adesao: 0 }).map((fatia) => fatia.parte),
    'quadro vazio não divide por zero',
  );
  casos += 1;

  afirmarIgual(
    [100, 75, 0],
    tamanhoDasBarras([4, 3, 0]),
    'barras de uma lista são medidas contra a maior',
  );
  casos += 1;
  afirmarIgual([0, 0], tamanhoDasBarras([0, 0]), 'lista só de zeros tem barras vazias');
  casos += 1;

  return casos;
}
