# Spec — Quadro de Sócios

Dezembro de 2026.

## Ideia

O CRUD de pessoas do livro vira a **secretaria de uma associação**: as pessoas cadastradas podem
aderir a um plano, recebem mensalidades todo mês e ficam **em dia** ou **atrasadas** conforme pagam.
O cadastro de pessoas (nome, CPF, RG, nome da genitora) continua igual; o que muda é o que se faz
em volta dele.

Quem usa é a pessoa da secretaria. Ela precisa responder rápido a três perguntas: *quem é sócio*,
*quem está devendo* e *quanto entrou este mês*.

## Funções

1. **Planos** — catálogo com nome e valor mensal. Plano em uso não pode ser excluído.
2. **Adesão** — tornar uma pessoa sócia: plano, dia de vencimento (1 a 28), data de adesão e e-mail
   de contato opcional. A adesão gera o número de matrícula. Dá para trocar de plano, desligar o
   sócio e readmitir.
3. **Mensalidades** — lançar a cobrança de um mês para todos os sócios ativos de uma vez. Lançar de
   novo o mesmo mês não duplica nada. O valor é o do plano no momento do lançamento.
4. **Baixa** — registrar o pagamento (data e forma), estornar uma baixa feita por engano e cancelar
   uma mensalidade ainda não paga.
5. **Situação** — calculada, nunca digitada: *em dia*, *atrasado* (quantas parcelas e quanto deve),
   *desligado* ou *sem adesão*. Mensalidade vencida é a que não foi paga e venceu antes de hoje.
6. **Balanço** — tela de resumo: previsto × recebido do mês, o que venceu e não entrou, os últimos
   seis meses, sócios por plano e a lista de quem mais deve.

Regra que protege o histórico: pessoa com mensalidade lançada não pode ser excluída. Primeiro se
cancelam (ou estornam e cancelam) as mensalidades; aí a exclusão leva a adesão junto.

## Fora do escopo

Login, envio de e-mail, boleto ou PIX de verdade, juros e multa, mais de uma adesão por pessoa,
paginação. Endereço, vários contatos, categorias e aniversários também ficam de fora de propósito:
outro trabalho da turma já seguiu esse caminho.

## Regras que não mudam

- Sem framework e sem dependências: nada de Composer, nada de `npm install`.
- Camadas do livro: `Router → Controller → Service → Repository`. SQL só no repositório; o serviço
  não conhece HTTP. Cada repositório tem interface, implementação PDO e um dublê em memória, e o
  mesmo contrato roda contra os dois.
- Site com ES Modules e DOM montado só com `createElement` e `textContent`.
- Testes antes do código, no mini-runner do projeto. Três suítes: unidade, HTTP e site.
- `docker compose up --build` sobe tudo.
- Dados de demonstração fictícios, carregados só quando o banco está vazio.

## Decisões de projeto

| Assunto | Decisão | Motivo |
| --- | --- | --- |
| Dinheiro | inteiro em centavos, na API e no banco | evita erro de arredondamento de ponto flutuante |
| Datas | texto `AAAA-MM-DD`; competência `AAAA-MM` | ordena como texto e o SQLite não tem tipo de data |
| "Hoje" | interface `Calendario`, injetada nos serviços | atraso depende do dia; teste precisa fixar a data |
| Matrícula | o próprio id da adesão (`AUTOINCREMENT`) | número nunca é reaproveitado |
| Situação | calculada no domínio a partir das mensalidades em aberto | um campo gravado ficaria errado no dia seguinte |
| Regra violada | exceção própria, traduzida para **409** com código | 422 é campo inválido; 409 é "agora não pode" |
| Resumo | calculado no serviço, com objetos de domínio | testável com os dublês, sem SQL de relatório |
| Endereço da API | mesmo host da página, porta 8081 | página em 127.0.0.1 chamando `localhost` trava no Windows |
| Cache | site servido com `Cache-Control: no-cache` | o navegador segurava JavaScript antigo |
| Navegação | `?aba=`, `?pessoa=` e `?mes=` com a History API | o botão voltar funciona e o endereço pode ser copiado |

## Telas

Uma tela só, dividida em duas colunas:

```
┌──────────────── Quadro de Sócios ───────────────────────────────────────┐
│ QUADRO (sempre visível)   │  [ Ficha ][ Cobrança ][ Planos ][ Balanço ] │
│ buscar...                 │                                             │
│ (Todos)(Em dia)(Atrasados)│  conteúdo da aba escolhida                  │
│ ┌───────────────────────┐ │                                             │
│ │ Ana Clara    EM DIA   │ │  Ficha: cadastro, adesão e mensalidades     │
│ │ nº 0007 · Individual  │ │  da pessoa escolhida no quadro              │
│ └───────────────────────┘ │                                             │
│ ┌───────────────────────┐ │                                             │
│ │ Zeca Prado  ATRASADO  │ │                                             │
│ └───────────────────────┘ │                                             │
└───────────────────────────┴─────────────────────────────────────────────┘
```

- **Quadro** (esquerda): um cartão por pessoa, com selo de situação; busca por nome, CPF ou
  matrícula; filtro por situação com contagem.
- **Ficha**: dados da pessoa (o CRUD do livro), a adesão e a lista de mensalidades com os botões de
  baixa, estorno e cancelamento.
- **Cobrança**: escolher o mês, lançar e dar baixa em sequência.
- **Planos**: catálogo.
- **Balanço**: o resumo.

Visual de papel e tinta: fundo creme, verde-musgo como cor principal, terracota para atraso,
títulos com serifa, selo de situação como carimbo.

## API (resumo)

| Método | Rota | O que faz |
| --- | --- | --- |
| GET, POST | `/pessoas` | lista as fichas; cadastra pessoa |
| GET, PUT, DELETE | `/pessoas/{id}` | ficha; altera; exclui (409 se houver mensalidade) |
| PUT | `/pessoas/{id}/adesao` | adere ou altera plano, vencimento e e-mail |
| POST, DELETE | `/pessoas/{id}/adesao/desligamento` | desliga; readmite |
| GET | `/pessoas/{id}/mensalidades` | mensalidades da pessoa |
| GET, POST | `/planos` | lista com contagem de sócios; cria |
| PUT, DELETE | `/planos/{id}` | altera; exclui (409 se em uso) |
| GET | `/mensalidades?competencia=AAAA-MM` | mensalidades do mês |
| POST | `/mensalidades/lancamento` | lança o mês para os sócios ativos |
| PUT, DELETE | `/mensalidades/{id}/pagamento` | dá baixa; estorna |
| DELETE | `/mensalidades/{id}` | cancela (409 se paga) |
| GET | `/balanco?mes=AAAA-MM` | resumo |

## Etapas

1. Base: calendário, leitura de `?chave=valor`, mesmo host, sem cache, banco e projeto renomeados.
2. Planos na API.
3. Adesão, desligamento e readmissão na API; a lista de pessoas passa a devolver fichas.
4. Mensalidades, baixa, estorno e situação na API.
5. Balanço e dados de demonstração na API.
6. Site: quadro e ficha lado a lado, com visual novo.
7. Site: cobrança, planos e balanço.
8. README, teste de fumaça e conferência final.

Cada etapa tem um plano próprio nesta pasta e termina com as suítes verdes, conferência no
navegador e commit.
