# Etapa 4 — Mensalidades, baixa e situação na API

## Testes primeiro
- Contrato de `MensalidadeRepository`: única por adesão e competência; listas por adesão, por
  competência e em aberto.
- Lançamento: cria uma por sócio ativo que já tinha aderido naquele mês; repetir não duplica;
  desligado fica de fora; competência além do mês que vem é recusada.
- Baixa: data padrão hoje, não aceita data futura nem forma desconhecida; baixar duas vezes é regra
  violada. Estorno só de paga. Cancelamento só de não paga.
- Situação: vencida ontem e não paga → `atrasado`, com parcelas e valor devido; paga → `em_dia`.
- Excluir pessoa com mensalidade → regra violada; sem mensalidade → leva a adesão junto.
- HTTP: as rotas de `/mensalidades` e `GET /pessoas/{id}/mensalidades`.

## Código
- Tabela `mensalidades`.
- `Domain/Mensalidade`, `MensalidadeRepository` + PDO, `CobrancaService`, `CobrancaController`,
  `MensalidadePresenter`.

## Pronto quando
Suítes verdes; pelo `curl`, lançar um mês, dar baixa, estornar e cancelar.
