# Etapa 2 — Planos na API

## Testes primeiro
- Contrato de `PlanoRepository` (SQLite em memória e dublê): criar, buscar, buscar por nome sem
  diferenciar maiúsculas, ordenar por nome, atualizar, remover, recusar nome repetido.
- Validação: nome de 2 a 60 caracteres; valor inteiro em centavos entre R$ 1,00 e R$ 10.000,00.
- Serviço: nome repetido vira erro no campo `nome`; 404 para id ausente.
- HTTP: `GET/POST /planos`, `PUT/DELETE /planos/{id}`.

## Código
- Tabela `planos`.
- `Domain/Plano`, `Domain/PlanoValidator`, `Repository/PlanoRepository` + `PdoPlanoRepository`,
  `Service/PlanoService`, `Controller/PlanoController`, `Http/PlanoPresenter`.
- `Routes` passa a receber uma fábrica por controller (continua sem abrir o banco em `/health`).

## Pronto quando
Suítes verdes; `curl` cria, altera e exclui um plano.
