# Etapa 5 — Balanço e dados de demonstração

## Testes primeiro
- Balanço com calendário fixo: previsto, recebido, a vencer e vencido do mês; contagem por
  situação; seis meses em ordem; sócios por plano; devedores do maior para o menor.
- Demonstração: banco vazio recebe planos, pessoas, adesões e seis meses de mensalidades; banco com
  qualquer pessoa ou plano não recebe nada; rodar duas vezes não duplica; todo CPF é válido e todo
  e-mail termina em `@exemplo.com`.
- HTTP: `GET /balanco` e `GET /balanco?mes=`.

## Código
- `Service/BalancoService`, `Controller/BalancoController`.
- `src/Amostra/` com os dados e o carregador, que passa pelos serviços (as regras valem para a
  demonstração também).
- `bin/semear.php`, chamado na subida do container e pelo `iniciar.ps1`.

## Pronto quando
Suítes verdes; API subindo com banco vazio já responde o balanço com números.
