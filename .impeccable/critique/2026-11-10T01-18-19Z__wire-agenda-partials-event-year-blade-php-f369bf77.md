---
target: eventos views anuais agenda
total_score: 22
max_score: 40
na_heuristics: 
p0_count: 1
p1_count: 3
target_identity: "file:C:\\www\\ccbnexus\\resources\\views\\livewire\\agenda\\partials\\event-year.blade.php"
target_fingerprint: "sha256:1473cfed81ae7d1a00f9c0c1916b7dff5256855802a5e49804d807d2b6c027c2"
target_path: "C:\\www\\ccbnexus\\resources\\views\\livewire\\agenda\\partials\\event-year.blade.php"
timestamp: 2026-11-10T01-18-19Z
slug: wire-agenda-partials-event-year-blade-php-f369bf77
---
Method: dual-agent (A: b8f9aaba-bd9b-4741-9084-fc27a40686b9 · B: 90120ac1-c9d6-4c64-a109-4322a62b92d2)

# Design Health Score

| # | Heuristic | Score | Key Issue |
|---|-----------|-------|-----------|
| 1 | Visibility of System Status | 3 | year mode sem aria-selected; dia→mês perde o dia |
| 2 | Match System / Real World | 2 | conflito cross-casa; dual Calendário; Gantt≠Planejamento |
| 3 | User Control and Freedom | 3 | openMonth descarta o dia clicado |
| 4 | Consistency and Standards | 2 | S…D vs Seg…Dom; touch <44px em modos anuais |
| 5 | Error Prevention | 2 | 271 “conflitos” alarmam cultos paralelos normais |
| 6 | Recognition Rather Than Recall | 2 | 6 modos anuais sem guia de tarefa |
| 7 | Flexibility and Efficiency | 3 | muitos caminhos sem priorização |
| 8 | Aesthetic and Minimalist Design | 1 | stack de controlos + Gantt wall |
| 9 | Error Recovery | 2 | empty states empilhados com chrome vazio |
| 10 | Help and Documentation | 2 | só hints de uma linha |
| **Total** | | **22/40** | Acceptable — significant improvement needed |

## Design Specificity Verdict

**LLM:** Shell Operate = CCB Nexus. Modos anuais (Quadros/Gantt/Cronograma/Planejamento) drift para suite genérica de planeamento. Specificity salva por pt-BR, escopo e status tones; enfraquecida por mode sprawl e semântica de conflito.

**Deterministic scan:** 18 advisory `design-system-font-size` (16 em event-year, 1 week, 1 month). Browser inject: 151 hits — 148 nested-cards (FP no Quadros), 1 skipped-heading h1→h3, 1 low-contrast sidebar (fora do alvo), 1 edge-flush.

**Visual overlays:** Inject em produção `?view=year` (localhost down). Overlay visível nas screenshots Quadros; re-inject por ychart não refeito.

## Overall Impression

Chrome Operate sólido; camada Anual sobrecarrega o facilitador. Maior oportunidade: semântica de conflito + um caminho anual por omissão + navegação dia→Agenda.

## What's Working

1. Vistas Semana/15 dias, tabs 44px, Ocorrências/Séries ocultas no Anual.
2. Ponte Anual→mês (Abrir mês / headers).
3. Paginação da Agenda com rodapé claro.

## Priority Issues

### [P0] Gantt “conflitos” em qualquer local
- Why: 271 alarmes em Embu para cultos paralelos normais.
- Fix: default mesmo local/sala; opcional qualquer local; renomear para Conflitos.
- Suggested: /impeccable clarify + harden

### [P1] Sobrecarga 5 vistas × 6 modos
- Fix: default Calendário anual; agrupar avançados; rótulos por tarefa.
- Suggested: /impeccable distill

### [P1] Clique no dia perde o dia (openMonth→startOfMonth)
- Fix: openDay → vista Agenda nesse cursor.
- Suggested: /impeccable harden

### [P1] Empty state + chrome vazio (calendário/quadros/cronograma/planejamento)
- Fix: gate do chrome quando vazio (padrão Tabela).
- Suggested: /impeccable polish

### [P2] Touch/type densos (min-h-9, text-[9px])
- Suggested: /impeccable adapt

## Persona Red Flags

**Facilitador regional:** Gantt 271; 6 modos; tap no dia perde foco; dual Calendário.
**Casey mobile:** alvos <44px; sticky board sem max-md:top-16.
**Sam a11y:** modo anual sem aria-selected; barras por title.

## Minor Observations

- Headers S T Q… vs Seg…Dom
- Default yearChart=board vs Calendário primeiro na lista
- Deploy remoto sem botão Calendário anual (source tem)
- nested-cards FP no Quadros

## Questions to Consider

1. Conflito = mesma sala, ou continua qualquer horário?
2. Um job principal do Anual: densidade, quadros, conflitos ou timeline?
3. Top tab Calendário → Semana?
