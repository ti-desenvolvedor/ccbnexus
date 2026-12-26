# CAL-02 — Vistas da agenda (UX)

**Estado:** fechado (UX)  
**Data:** 2026-10-16  
**Contrato de dados:** `docs/CAL_01_AGENDA_READ_CONTRACT.md`  
**Implementação visual:** CAL-04, CAL-05, CAL-06. Este documento não altera PHP de domínio.

## Objetivo da tela

A página já existente `/agenda/events` passa a ser o único lugar das quatro vistas. O cabeçalho continua «Agenda / Eventos» e o botão «Novo evento» (só com `create`). O contexto ativo permanece no topbar; a página repete o nome da regional para a pessoa saber o que está a ver antes de gerar PDF.

O seletor de vista não cria rotas novas. O estado fica na query da página para sobreviver a refresh e a «abrir noutro separador»:

| Parâmetro | Valores | Omissão |
|-----------|---------|---------|
| `view` | `week`, `list`, `month`, `agenda`, `year` | `month` |
| `list` | `occurrences`, `series` | `occurrences` (só vale com `view=list`; em `year` força ocorrências) |
| `span` | `7` (semana), `15` (quinzena) | `7` (só com `view=week`) |
| `ychart` | `calendario`, `board`, `table`, `gantt` (conflitos), `cronograma`, `planejamento` | `board` (só com `view=year`) |
| `cursor` | `YYYY-MM-DD` | hoje |

Filtros de pesquisa, tipo e canal mantêm-se ao mudar de vista e ao andar no tempo. São os mesmos campos do CAL-01 e os mesmos que o PDF recebe.

## Hierarquia de campos / abas

Ordem vertical, de cima para baixo:

1. **Contexto da leitura** — uma linha: «Contexto: {nome da regional}». Se `regionalId` é nulo: faixa âmbar «Esta tela mostra todas as regionais a que tem acesso. Selecione uma regional no topo para sincronizar o calendário.» Se `includesDrafts`: texto curto «Inclui rascunhos» ao lado do contexto.
2. **Vistas** — `role="tablist"`, cinco separadores com texto (não só ícone), `aria-selected`, alvo mínimo 44px: **Calendário**, **Lista**, **Mensal**, **Agenda**, **Anual**.
3. **Submodo da lista** — só fora de Anual: dois botões **Ocorrências** e **Séries**. Séries é a tabela operacional atual (`mode=series`). Ocorrências é a cronologia do mês (`mode=occurrences`, `window=month`). Em Anual o submodo some e fica sempre `occurrences`.
4. **Tempo** — «Anterior», «Hoje», «Seguinte» e o rótulo no centro. Calendário: semana («12–18 out 2026»), semana ISO de segunda a domingo. Mensal, Agenda e Lista em Ocorrências: «outubro 2026». Anual: «2026» e navega por ano civil. Em Séries, em qualquer vista, o bloco de tempo **não aparece** (a janela é ignorada pelo contrato).
5. **Filtros** — pesquisa; tipo, situação e canal em `x-nexus.searchable-select` (mostra as primeiras opções e filtra ao digitar). Empilham em coluna até `lg`.
6. **Relatório** — a Agenda só cadastra e mostra eventos. O botão secundário «Relatório na Secretaria» (só com `visualizar_relatorios` ou super-admin) leva a **Secretaria → Relatório da agenda** no ano do `cursor`, onde o PDF anual é configurado, gerado em revisões, aprovado e compartilhado (AGR).
7. **Corpo** da vista activa.

Mapeamento vista → critério (quem implementa não inventa outro):

| Vista | `mode` | `window` |
|-------|--------|----------|
| Calendário | `occurrences` | `week` (7 dias) ou `days15` (15 dias, `span=15`) |
| Lista / Ocorrências | `occurrences` | `month` |
| Lista / Séries | `series` | (nenhuma) |
| Mensal | `occurrences` | `month` |
| Agenda | `occurrences` | `month` |
| Anual | `occurrences` | `year` |

### Anual (Calendário / Quadros / Tabela / Gantt / Cronograma / Planejamento)

Dentro de **Anual**, alternador **Calendário** / **Quadros** / **Tabela** / **Gantt** / **Cronograma** / **Planejamento**. Sem a palavra “Trello” na UI.

- **Calendário:** mural dos 12 meses com densidade por dia; clique abre a vista mensal.
- **Quadros:** doze colunas (meses), cartões = ocorrências.
- **Tabela:** planilha do ano (data, hora, título, tipo, local, situação).
- **Gantt:** conflitos de **horário** (sobreposição entre quaisquer eventos); cartões do par + timeline por dia.
- **Cronograma:** timeline com cartões por série.
- **Planejamento:** Gantt gráfico de planejamento (barras coloridas por estado no eixo do ano).

Sem PDF nesta vista. Feriados não entram.

### Calendário (semana / 15 dias)

Grelha hora × dia em **largura total**, 07:00–21:00, coluna da hora sticky. Alternador **Semana** / **15 dias** (`span=7|15`). Em 15 dias a janela começa no `cursor` (dia) e avança 15; Anterior/Seguinte saltam 15 dias. Em semana mantém segunda–domingo. Célula vazia clicável cria evento (com `create`). Cores só de estado. Clique com `update` abre edição rápida.

### Lista

- **Ocorrências:** tabela a partir de `md`; abaixo de `md`, cartões. Colunas: data e hora, título, tipo, local (sala, senão local, senão «—»), quem atende, canais (Boletim / WA, como hoje), estado, ações. Ações: «Confirmar» com `respond`, «Editar» com `update`. Paginação não se aplica (coleção do mês).
- **Séries:** a tabela actual, com paginação. «Editar» e «Confirmar» mantêm-se.

### Mensal

Sete colunas, segunda a domingo, semanas do mês civil. Dia de hoje com realce. Dias do mês vizinho esbatidos e sem eventos. Em cada dia, no máximo três linhas «HH:mm Título». Se houver mais, a quarta linha é «+N» e muda para a vista Agenda no mesmo `cursor` (não abre um popover). Clique na linha com `update` abre a edição (pai, se for ocorrência).

### Agenda

Lista vertical do mês, um bloco por dia que tem eventos. Dias vazios não ocupam página. Cabeçalho do dia: «segunda, 13 de outubro». Cada evento: intervalo de horas, título, tipo, local ou sala, quem atende, badges de canal e, se não for publicado, o badge de estado. É a vista feita para ler e para o PDF em retrato.

### PDF (Secretaria → Relatório da agenda)

O caderno anual (capa, índice, listagem geral, um calendário por mês com badges de dias com evento e legenda, anotações, capa final) é gerado em `/secretaria/relatorio-agenda`. Cada revisão guarda a configuração e uma cópia congelada dos eventos; aprovar exige uma conferência e trava a revisão. Links públicos de prévia (revisão mais recente) e de versão aprovada seguem o padrão LPR. A rota antiga `agenda/events/pdf` redireciona para a página no mesmo ano.

Cor por evento: no cadastro do evento (aba Avisos, «Cor no relatório da agenda») escolhe-se Azul, Vinho ou Roxo; vazio é o verde padrão. A cor pinta o dia no calendário do mês (a primeira cor do dia vence), o horário e o título da linha no mês e o título na listagem geral, e passa às ocorrências da série. O texto da legenda de cada cor fica na configuração do relatório (ex.: «Eventos do Brás»); sem texto, a legenda diz «Evento em destaque (azul)». A legenda passa a duas colunas quando tem mais de três itens.

Caderno por administração: com uma administração no contexto do topo, o relatório da agenda vira o caderno daquela administração, com revisões, padrão e links próprios (`agenda_reports.administration_id`; o caderno da regional tem `administration_id` nulo). Evento regional é o que não tem administração. Abrangência: no caderno da regional, «Toda a regional» ou «Só os eventos regionais»; no da administração, «Só desta administração» ou «Desta administração e os eventos regionais». Quando o caderno junta os dois, os eventos regionais levam a etiqueta «Regional» (desligável). «Escolher quais eventos entram» lista os eventos do ano, um por série, com a etiqueta Regional; desmarcar tira o evento (a série inteira) só da próxima revisão: os tirados não vão para o padrão salvo. Quem tem atribuição escopada só na administração não vê eventos regionais na leitura da agenda, e por isso eles também não aparecem no caderno dessa pessoa.

## Estados (vazio, loading, erro, sucesso)

- **Vazio no período** (ocorrências): `x-nexus.empty-state`, título «Nenhum evento neste período», descrição «Ajuste a pesquisa, o tipo ou o canal, ou mude o mês.» CTA «Novo evento» só com `create`.
- **Vazio de séries:** título «Nenhuma série neste contexto», descrição a apontar o seletor de regional no topo. CTA «Novo evento» com `create`.
- **Truncado:** faixa por cima do corpo, não substitui a lista. Some quando o resultado volta com `truncated = false`.
- **A carregar:** a zona do corpo baixa de opacidade com `wire:loading`. Separadores, filtros e PDF permanecem utilizáveis. Não há toast de sucesso na leitura.
- **Período rejeitado pela query:** alerta inline «Período inválido.» e o cursor volta a hoje.
- **403:** a página de eventos nem chega a montar (já é `viewAny`).

Cancelados e rejeitados não têm estado visual: o contrato não os devolve.

## Breakpoints / mobile

- Separadores: fila com scroll horizontal, cada um `min-h-[44px]`, sem esconder o rótulo.
- Filtros: `flex-col` até `lg:flex-row`.
- Calendário e grelha mensal: `overflow-x-auto`; a coluna da hora e o número do dia não desaparecem.
- Agenda: uma coluna; o cabeçalho do dia pode ficar sticky.
- Lista de ocorrências: cartões abaixo de `md`, tabela daí para cima. Séries seguem a mesma troca.
- «Relatório na Secretaria» em ecrã estreito fica por baixo dos separadores, largura total, 44px.

## Atalhos e Facilitador

Não há atalho global novo. `g e` e a paleta (`Ctrl+K`) continuam a abrir Eventos. Anterior/seguinte são botões, não teclas, para não competir com a pesquisa.

Não se acrescenta item de menu. Pendente de aprovação lê-se no badge âmbar dentro da vista em que a pessoa já está. Nada nesta tela aprova, rejeita ou cancela: não há campo de justificativa.

## Critérios de aceite de usabilidade

- As quatro vistas estão na mesma página, com rótulo visível e estado seleccionado perceptível no teclado.
- Mudar de vista não limpa pesquisa, tipo nem canal.
- Lista/Séries não mostra navegação de mês.
- A Agenda não gera PDF; o atalho «Relatório na Secretaria» só aparece para quem pode ver relatórios.
- Período sem eventos usa `x-nexus.empty-state` e não uma célula vazia de tabela.
- Em menos de `md`, a lista de ocorrências é cartão; alvos de toque ≥ 44px.
- Ocorrência com permissão de edição abre o evento pai.
- Faixa de 500 ocorrências aparece na tela e no PDF quando `truncated` é verdadeiro.
