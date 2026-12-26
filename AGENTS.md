## CCB Nexus — Papéis e Fluxo

Este projeto usa um fluxo fixo de “papéis” para guiar a implementação com consistência e escalabilidade.

### Fluxo obrigatório (sempre)

1. **Gerente de projetos**: quebra a entrega, define aceite, delega e só fecha a fatia com o checklist verde. **Não gera código.** (O nome antigo Orquestrador é este papel.)
2. **Backend**: schema, services, policies e validações. Boundaries e relacionamentos ficam aqui. **Sem regra de negócio em controllers.**
3. **Frontend**: implementa UI Livewire/Tailwind e **mantém** o especialista de usabilidade (`agents/usabilidade.md`).
4. **SQL performance** (quando há lista, filtro, agenda ou relatório): índices, N+1, plano de query.
5. **Security**: escopo multi-regional, authz, auditoria, segredos.
6. **QA**: testes de aceite e regressão.
7. **DevOps** (quando há fila, cache, scheduler ou deploy): Redis, build, FTP/SSH.

### Stack e padrões

- Laravel 13+, Livewire, TailwindCSS, MySQL, Redis
- SOLID, Clean Architecture, Service Layer, Repository (quando necessário)
- Cursor: regra TALL (`.cursor/rules/02-tall-stack.mdc`), Context7 MCP (`.cursor/mcp.json`), pre-commit gitleaks+Semgrep (`scripts/install-dev-hooks.ps1`). Task Master só quando o backlog crescer (`.cursor/mcp.task-master.example.json`).

### Regra de qualidade (obrigatória)

- **Toda alteração de comportamento** (schema, service, policy, Livewire, query, validação) exige **teste de regressão na mesma entrega** (Feature ou Unit), com pelo menos um caso negativo quando houver authz/escopo.
- Fatia/PR sem esse teste **não fecha**. Preferir alargar `ScopeLeakReviewTest`, `RbacPersonaSmokeTest` / matriz RBAC, ou o módulo tocado — não enfraquecer asserts existentes.
- Só copy/docs sem mudança de comportamento ficam isentos.

### Módulos alvo (expansão)

- Acesso (login, solicitação e aprovação)
- Usuários (perfis/permissões **granulares e escopadas**)
- Organização operacional (multi-regional):
  - **Regional** (cada regional opera de forma independente)
  - **Administração** (subdivisão dentro da regional)
  - **Casa de oração** (pertence a uma administração)
- Infraestrutura física e logística:
  - **Locais** (`locations`): endereço reutilizável com **dono explícito** — `administration_id` (catálogo da administração) ou `regional_id` (sede regional). Ao cadastrar casa de oração, sala ou evento, os selects de local listam **somente** locais da administração/regional em contexto (sem vazamento entre Itapecerica, Embu, etc.).
  - **Endereços** morph (`addresses`) — legado/complementar; preferir `locations` nos formulários atuais
  - **Salas de reunião** podem pertencer a:
    - **Casa de oração**, ou
    - **Administração**
  - **Reservas de salas** (conflitos de agenda, cancelamento, histórico; aprovação quando necessário)
- Agenda / Eventos / Modelos / **Públicos** (taxonomia hierárquica — ver secção dedicada abaixo) / Papéis de evento / Estrutura
- Avisos automáticos e regras editáveis
- Aprovações, Auditoria, Relatórios
- **Secretaria — Lista de Batismos e Diversos** (boletim PDF, Rn, canais boletim/WA), Relatório de Marcações (M+2/M+3), avisos/alterações/coletas, grupos WhatsApp — ver `docs/ADR_LISTA_BATISMOS_E_AGENDA.md`; agenda anual Excel = `docs/AGD_01_AGENDA_ANUAL_EXCEL.md`

### Regras de domínio importantes (multi-regional + permissões)

- **Escopo de dados**: quase tudo deve ser consultável/gerenciável apenas dentro do escopo autorizado (**Regional → Administração → Casa de oração**), com políticas explícitas para evitar vazamento entre regionais.
- **Contexto ativo**: quando um usuário tiver acesso a mais de um escopo, a UI deve exigir/selecionar **contexto ativo** (regional/administração/casa) antes de ações sensíveis.
- **RBAC**: além de papéis (roles), o sistema deve suportar **permissões específicas por recurso/ação** (ex.: gerenciar endereços, gerenciar salas, criar/cancelar reserva, aprovar reserva), sempre validadas com **Policy/Gate** considerando **permissão + escopo + estado**.
- **Facilitadores e moderadores (governança transversal)**:
  - **Facilitador**: apoia fluxos (acesso, cadastros, reservas, eventos), reduz atrito e garante que requisitos/comprovações estejam completos antes de avançar etapas.
  - **Moderador**: pode intervir em conteúdo/configurações sensíveis (ex.: regras de avisos, publicações/comunicações, casos de conflito em reservas), sempre com **justificativa** e **auditoria**.
  - Esses papéis devem existir como **capacidades explícitas** (permissões) e podem ser atribuídos por **escopo** (regional/administração/casa), sem “superpoder” global acidental.
- **Reservas**: impedir sobreposição de horários na mesma sala; registrar **auditoria** (quem/quando/o quê) e suportar fluxo de **aprovação** quando aplicável.
- **Locais (endereços)**: cada registo em `locations` pertence a uma **administração** (obrigatório no cadastro normal) ou à **sede regional** (`regional_id`, sem administração). Filtros em listagens e formulários respeitam o escopo; super-admin também filtra pela administração/regional selecionada no formulário.
- **Slugs**: gerados automaticamente via `SlugService` a partir do nome (sem campo na UI); mantidos na edição para estabilidade de referências.
- **Salas**: sempre vinculadas a um “dono” explícito (**Administração** ou **Casa de oração**) para que permissões, reservas e relatórios respeitem o **escopo correto**.

### Públicos, grupos, departamentos e cargos (domínio ampliado)

O cadastro plano de “público” (`Audience` com nome/slug apenas) é **insuficiente** para secretaria, segmentação de comunicações e relatórios. Abaixo está a **modelagem alvo** sintetizada (analista + alinhamento organizacional). **Cadastro de pessoas** e vínculo pessoa ↔ estrutura **não** entram na primeira fatia de implementação, mas o desenho deve **antecipar** múltiplas filiações por pessoa.

#### Separação conceitual (obrigatória)

- **RBAC (Spatie — `roles` / `permissions`)**: quem pode **operar o sistema** (criar evento, aprovar reserva, moderar). Não misturar com a taxonomia abaixo.
- **Público / estrutura colaborativa (domínio CCB)**: grupos, subgrupos, **departamentos** e **cargos** usados para **classificar eventos**, **público-alvo**, **avisos**, relatórios e, no futuro, **roteamento** (ex.: aprovação por cargo responsável).

#### Entidades e hierarquia lógica

1. **Grupo de público** (raiz temática): ex. *Colaboradores administrativos*, *Colaboradores locais*, *Ministério*, *Música*, *Música — ensaio regional*. Atributos: nome, slug, ordem, ativo, opcionalmente `regional_id` quando o catálogo for regional.
2. **Subgrupo** (opcional): refinamento dentro do grupo; ex. *Colaboradores estatutários* sob *Colaboradores administrativos*. Um cargo pode ser apresentado na UI agrupado por subgrupo mesmo que no banco a chave estrangeira principal seja departamento + nome.
3. **Departamento** (entidade própria): unidade funcional (Presidência, Secretaria, Tesouraria, Saúde, etc.). Deve carregar **âmbito explícito**:
   - **Regional**: válido para toda a regional (ex.: tesouraria regional).
   - **Administração** ou **Casa de oração (local)**: departamentos que existem **abaixo** da regional, no nível administrativo ou na casa.
   - Regra de produto: **Regional → departamentos regionais**; **Administração** herda contexto regional e pode ter **departamentos locais**; **Casa de oração** tem departamentos **estritamente locais** quando aplicável. O arquiteto deve fixar FKs (`regional_id`, `administration_id`, `prayer_house_id`) com invariantes (ex.: não misturar escopos inválidos).
4. **Cargo / função** (folha selecionável): ex. *Presidente*, *Conselheiro fiscal*, *Tesoureiro*, *Ancião*, *Encarregado regional de música*. Pertence a **um departamento** (no sentido “lotação” organizacional). Campos típicos: nome, slug, `department_id`, ordem, ativo, `meta` para sinônimos ou notas.
5. **Colaboradores da administração e a regional**: os colaboradores vinculados à **administração** (e, por extensão, à estrutura que **compõe / sustenta a regional** no plano operacional) atuam em **departamentos** com âmbito regional ou local. Entre esses cargos destacam-se os **coordenadores de departamento** — responsáveis pela articulação do departamento naquele âmbito (ex.: coordenador da Secretaria regional, coordenador da Tesouraria na administração). No produto isto materializa-se como **cargo** no departamento correspondente, marcado quando aplicável como **coordenador de departamento** (flag explícita), para filtros, relatórios e futuras regras de notificação/aprovação.
6. **Classificações transversais**: exemplos como *Ativo imobilizado*, *Voluntário*, *Saúde* podem ser modelados como **subgrupos**, **tags** em `meta`, ou **departamentos** com tipo “transversal”, conforme decisão do arquiteto — o importante é não duplicar semântica entre três lugares.

#### Exemplos de catálogo (referência de negócio, não norma rígida)

- *Colaboradores administrativos* → *Estatutários* → cargos vinculados a departamentos (Presidência, Secretaria, Tesouraria): Presidente, Vice-presidentes, Secretário, Vice-secretários, Tesoureiro, Vice-tesoureiro, Conselho fiscal (titular/suplente), auxiliares, **coordenadores de departamento** (âmbito regional ou na administração que sustenta a regional), etc.; mais eixos como *Ativo imobilizado*, *Voluntário*, *Saúde* quando fizer sentido como subgrupo ou departamento.
- *Colaboradores locais* → cargos como *Tesouraria da escrita local* e reutilização de eixos (*Ativo imobilizado*, *Voluntário*, *Saúde*) com âmbito **local**.
- *Ministério* → Ancião, Diácono, Cooperador do ofício ministerial, Cooperador de jovens e menores (cada um com departamento/ministério adequado no catálogo).
- *Música* (e variantes como ensaio regional) → Anciãos (contexto musical), encarregados regional/local, irmãs examinadoras, etc., sempre com **âmbito** coerente (regional vs local).

#### Regras de cardinalidade (futuro — pessoas)

- Uma **pessoa** poderá estar em **vários** grupos, subgrupos e **cargos** simultaneamente (com vigência opcional). O modelo relacional deve usar **tabelas de junção** (N:N), nunca um único `cargo_id` na pessoa.
- **Escopo**: atribuições futuras de pessoa a cargo devem respeitar **Regional / Administração / Casa** como hoje em `users` e políticas, para evitar “cargo de outra regional” visível ou editável sem permissão.

#### Processos de produto melhorados

- **Eventos (aba Público)**: seleção por **cargo** (preferencial), com atalhos por **subgrupo** ou **grupo** (expandir seleção para todos os cargos filhos), com validação de escopo (só cargos do catálogo visível na regional/contexto ativo).
- **Avisos e relatórios**: filtros e segmentação pela mesma taxonomia.
- **Secretaria**: manutenção do **catálogo** versionado por regional (e overrides locais se o produto permitir), com auditoria em alterações sensíveis.

#### Entrega em fatias (orquestrador)

1. Schema + seeds de referência (departamentos por âmbito, grupos exemplo).  
2. CRUD de catálogo (Policy + escopo).  
3. Migração do conceito atual `audiences` plano para **compatibilidade** (ex.: audiência legada = grupo folha ou mapeamento 1:1 temporário) — decisão explícita no PR.  
4. Atualização da aba **Público** no evento para pivôs com grupo/subgrupo/cargo.  
5. Fase posterior: **pessoas** e matrículas N:N.

### Agentes e skills do projeto

| Papel | Documento / skill |
|---|---|
| Gerente de projetos | [`agents/gerente-projetos.md`](agents/gerente-projetos.md) · skill `.cursor/skills/ccbnexus-gerente` · regra `.cursor/rules/01-orchestrator.mdc` |
| Frontend (mantém usabilidade) | [`agents/frontend.md`](agents/frontend.md) · [`agents/usabilidade.md`](agents/usabilidade.md) · skills `ccbnexus-frontend` e `ccbnexus-ux-designer` |
| Backend | [`agents/backend.md`](agents/backend.md) · skill `.cursor/skills/ccbnexus-backend` |
| QA | [`agents/qa.md`](agents/qa.md) · skill `.cursor/skills/ccbnexus-qa` |
| Security | [`agents/security.md`](agents/security.md) · skill `.cursor/skills/ccbnexus-security` |
| SQL performance | [`agents/sql-performance.md`](agents/sql-performance.md) · skill `.cursor/skills/ccbnexus-sql-performance` |
| DevOps | [`agents/devops.md`](agents/devops.md) · skill `.cursor/skills/ccbnexus-devops` |
| Escopo mestre | [`docs/CCB_NEXUS_SCOPE.md`](docs/CCB_NEXUS_SCOPE.md) |

**Backlog vivo (prioridade):**

| Estado | Item |
|---|---|
| Feito | Time de agentes (gerente, front, back, QA, security, SQL, devops); register off; aprovações server-side; race/lock reservas; roles sem elevação; deploy sem `.env` real |
| Feito | Menu Facilitador, contexto no chrome, Ctrl+K, empty states, calendário salas, setup/teardown, pedido com regional |
| Feito | Policies com escopo (Parking/catálogo/WhatsApp/Approvals); middleware `can:`; throttle; status sem env em prod |
| Feito | Docs `DEPRECATE_AUDIENCES.md` + `RBAC_SCOPED_DESIGN.md` |
| Feito | Revisão 2026-10: escrita da secretaria separada de `visualizar_relatorios`; registo sem regional invisível fora do super-admin; pedido de acesso não cruza regional |
| Feito | Lista de batismos: verificação por pessoa (botão verificado) e aprovação da publicação só com pelo menos uma verificação |
| Feito | Recuperar senha visível no login; admin envia link de redefinição; impersonate de suporte com auditoria (`personificar_usuario` fora dos papéis por omissão) |
| Feito | Secretaria: CRUD listar/criar/editar de Avisos, Alterações de culto e Coletas especiais com labels de data e lista na mesma página |
| Feito | RBAC escopado Opção B (`scoped_role_assignments`, `events.administration_id`, tipos `allowed_scopes`, personas/matriz de teste) |
| Feito | **LUP** — Laravel **13.42.0** (composer + prefixes SESSION/CACHE/REDIS; CSRF via PreventRequestForgery; skeleton legado) |
| Feito | **IMP** — importação de eventos por planilha (`importar_eventos`): upload → processamento com timeline/percentual → revisão de conflitos (manter/substituir/editar) → confirmação com justificativa; histórico e log por linha. Contatos e exportação Google Contacts adiados |
| Feito | **OCC** — alterar só uma data de evento recorrente: remarcar, cancelar ou voltar à série pelo drawer da agenda (motivo obrigatório + activity log); a série guarda por reconciliação e não desfaz exceções; lista «Datas alteradas nesta série» na aba Recorrência |
| Feito | **LPR** — link público de revisão da lista de batismos (`/lista/revisao/{token}`; versão aprovada em `/lista/aprovada/{token}`, links antigos redirecionam; a aprovada imprime sem marca d'água, a prévia mantém "PRÉVIA — NÃO OFICIAL" no papel): prévia (sempre a revisão mais recente da data) e versão aprovada (última revisão aprovada); só ver e imprimir, sem PDF/DOCX, bloqueio de seleção/cópia, marca d'água com data do acesso; prévia 7 dias e versão aprovada 15 ou 30 dias (escolha ao gerar e ao renovar), renováveis, revogável; token só com hash na busca e cifrado em repouso; auditoria em criar/renovar/revogar/abrir; com login, conferir e aprovar pelo próprio link enquanto em revisão (atalho "Entrar para conferir" para visitantes); marca d'água com nome/e-mail ou IP e escudo na tecla PrintScreen; confirmações em `<dialog>` e zoom (−/+/100%/ajustar à largura, Ctrl+roda) responsivo; apontar ajustes na folha (`baptism_list_report_annotations`: ponto em % por página + seção + texto) por qualquer pessoa com o link ativo (visitante informa o nome; IP guardado e throttle), cada apontamento avisa quem pode resolver na caixa de entrada e por e-mail (no máximo um e-mail a cada 30 min por revisão), banner e pontos numerados na folha da Secretaria, em revisão ou já aprovada ("Reportar ajuste"), sem dar conferir/aprovar; painel de ajustes no link e na Secretaria (todas as revisões da data), resolver/reabrir só com escrita da secretaria, remover só o autor enquanto aberto |
| Feito | **LAS** — lista de batismos em revisão acompanha a agenda: ao salvar, cancelar ou remover evento do boletim, os rascunhos da regional (última revisão da data, período ainda aberto) são gerados de novo depois da resposta, só se o conteúdo mudou; verificações apagadas, aviso na tela e activity log (`baptism_list_auto_synced`); listas aprovadas não mudam. Padrão da regional por secção (modelo + marcação) e "Atualizar datas" (períodos ao padrão) |
| Feito | **AGR** — relatório da agenda na Secretaria (`/secretaria/relatorio-agenda`): página própria para configurar e gerar o PDF anual (ano, filtros, páginas, feriados/legenda; padrão por regional), prévia da folha na coluna à direita, revisões com cópia congelada dos dados, conferir/aprovar/reprovar com auditoria, links públicos de prévia e versão aprovada (padrão LPR, `/agenda/revisao/{token}`); dias com compromisso em destaque no calendário do mês com legenda; na Agenda o botão "Gerar PDF" virou atalho para a Secretaria. Apontamentos na folha, conferir pelo link, sync automático e fila ficam para depois |
| Feito | **PUB** — público por evento na lista de batismos: campo "Público na lista de batismos" no evento (RCO/RMA/RLA/RLM; `events.meta.bulletin_audience`, vazio = texto padrão do tipo); seção agrupada com públicos diferentes sai em grupos (título uma vez, cada grupo com a sua descrição e as suas datas) no PDF, PDF Destaque e Word; descrição editada na lista força um texto só |
| Feito | **DUP** — duplicar evento (`/agenda/events/create?duplicar={id}`): botão "Duplicar" no formulário, nas ações da lista e no painel lateral; abre o formulário novo preenchido (público, local, estrutura, avisos, quem atende, público no boletim), sempre como evento único em rascunho; recusa cópia no mesmo início, local e sala; exige `create` + `view` do original (sem cruzar regional); activity log `event_duplicated` com o original |
| Feito | **LPD** — lista de batismos em revisão (rascunho) não mostra datas que já passaram (dia no fuso de São Paulo): a geração só traz eventos de hoje em diante, e os rascunhos perdem as datas passadas ao abrir na Secretaria, no PDF/Word, no link de revisão, no sync automático e ao aprovar (verificações mantidas; activity log `baptism_list_past_dates_removed`); lista aprovada fica como foi aprovada |
| Feito | **PUL** — "Quem atende" e "Público na lista de batismos" na aba Dados do evento; editar em lote (`/agenda/events/editar-em-lote`, `updateAny` = `editar_evento`) com três modos: Público na lista (só RCO/RMA/RLA/RLM, "Usar este texto", vazio = padrão do tipo), Estrutura (Manter/Sim/Não por item, refeições, previsão de participantes, especificação de outros materiais) e Avisos (lista de batismos, WhatsApp com modelo da regional, cor do relatório, trocar grupos); só muda o que foi escolhido e aplica as regras do formulário; série leva para todas as datas; recusa outra regional e data de série; activity log `event_bulk_edited` com antes/depois. Cancelar evento só na aba Dados, com `cancel` (escopo) e confirmação em modal com justificativa |
| Feito | **PRT** — "Público na lista de batismos" com editor (negrito, itálico, sublinhado, marcadores, linhas) no evento, no público em lote e na "Descrição da secção" da Secretaria; HTML saneado (`SimpleRichText`) e respeitado no PDF, PDF Destaque, Word e na tela. Data impressa na lista (`BaptismListDocumentBlocks::displayDate`): em revisão, a data da lista ou hoje se já passou; aprovada, a maior entre a data da lista e a da aprovação; `issue_date` gravada não muda |
| Feito | **QAS** — quem atende por data da série: na aba Recorrência, cada próxima data tem o seletor de quem atende (já vem preenchido), salvo na hora (`EventAttendantService`: `update` na data, servo da mesma regional, data não cancelada; activity log `event_attendant_changed`; lista de batismos em revisão atualizada); "Alterar só esta data" virou ícone com nome ao passar o mouse. Botões compactos: ações de cada evento na lista da Agenda só com ícone abaixo de 1280px; no Relatório da agenda, "Baixar PDF", "Compartilhar" e "Abrir em tela cheia" só com ícone no celular e quando a folha fica na coluna estreita (nome no `title` e para leitor de tela) |
| Feito | **AGV** — Agenda abre em Lista (ordem Lista, Semana, Mensal, Anual). Voltar ao ponto da agenda: a listagem guarda na sessão a vista, filtros, período e página (`AgendaListReturn`); formulário (salvar/voltar, também ao duplicar ou recarregar), editar e excluir em lote e confirmação de presença voltam a esse estado; referer da própria listagem tem prioridade, de fora é ignorado |
| Feito | **UPV** — detalhe de acesso do usuário (`/users/{id}`, `can:view,user`): telas e ações, permissões em português (papel vs direta) e âmbito; Visualizador vs Secretaria vs super-admin; outra regional continua 403 |
| Feito | **AGX** — excluir e restaurar revisões do relatório da agenda (`excluir_relatorio_agenda`, só Administrador por omissão): exclusão lógica, motivo obrigatório na aprovada, área «Revisões excluídas», PDF/prévia/links ignoram a excluída, número da revisão não se reutiliza; outra regional ou outro caderno de administração 403 |
| Próximo | **DUR** — duração/término no agendamento (UX sobre `starts_at`/`ends_at`); depois retirar CRUD `audiences`; pessoas N:N; casa de oração como dono de evento/aviso |

### Impeccable (UI)

Usar em trabalho de **frontend**: desenhar, criticar, polir ou ajustar telas Livewire (hierarquia, layout, copy, estados, acessibilidade). Não usar em tarefas só de backend.

- **Entrada:** `C:\Users\tgoncalves\.cursor\skills\impeccable\SKILL.md`. Ler a skill e o reference do comando pedido (`shape`, `critique`, `polish`, etc.) e seguir esse playbook; não o copiar para aqui.
- **Passos:** correr o contexto uma vez na sessão (`scripts\impeccable.cmd context --target <ficheiro ou rota>`, cwd no projeto); carregar o reference do comando; antes de editar UI, ler `reference/craft-floor.md`.
- **CSS deste projeto:** o CSS de produção é o build Vite em `public/build`. Classes Tailwind novas **não** aplicam até `npm run build`. Preferir utilitários que já existem no CSS compilado.

### Dual-agent (critique)

Correr em `/impeccable critique` de uma superfície concreta (ficheiro ou URL), antes de um redesign ou depois de uma mudança de UI visível. Não substitui **Security** nem **QA**. Procedimento: `reference/critique.md`.

Dois subagentes **isolados e em paralelo** (nenhum vê o output do outro); o pai só sintetiza no fim:

1. **Assessment A (design review):** especificidade, hierarquia, heurísticas, carga cognitiva, jornada.
2. **Assessment B (detector + browser):** `impeccable detect` e evidência visual no browser.

O relatório abre com `Method: dual-agent`. Sem ferramenta de subagente, o fluxo é sequencial e o relatório tem de começar com o banner `DEGRADED`. A pergunta ao utilizador é a última linha.

### Comando inicial recomendado

> “Atue como Gerente de projetos CCB Nexus e decomponha a próxima fatia do backlog”

> “Crie o módulo de autenticação completo seguindo o padrão definido”

