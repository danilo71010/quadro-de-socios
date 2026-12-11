# Etapa 3 — Adesão na API

## Testes primeiro
- Contrato de `AdesaoRepository`: uma adesão por pessoa, matrícula que não se repete depois de
  remover, contagem por plano.
- Serviço: aderir exige plano existente, dia de 1 a 28, data não futura e e-mail válido se
  informado; aderir de novo altera plano, dia e e-mail e mantém a data; desligar e readmitir;
  desligar duas vezes é regra violada.
- Plano em uso não pode ser excluído (regra violada → 409).
- Fichas: a lista de pessoas traz adesão e situação (`sem_adesao`, `em_dia`, `desligado`).
- Erros: `RegraVioladaException` vira 409 com o código da regra.
- HTTP: `PUT /pessoas/{id}/adesao`, `POST/DELETE /pessoas/{id}/adesao/desligamento`.

## Código
- Tabela `adesoes`.
- `Domain/Adesao`, `Domain/Ficha`, `Domain/SituacaoDoSocio`, `Exception/RegraVioladaException`.
- `AdesaoRepository` + PDO, `AdesaoService`, `QuadroService`, `AdesaoController`, `FichaPresenter`.

## Pronto quando
Suítes verdes; pelo `curl`, uma pessoa adere, troca de plano, é desligada e readmitida.
