# Especialista de usabilidade (UX / UI operacional) — CCB Nexus

Mantido pelo agente **Frontend** (`agents/frontend.md`). Este ficheiro é o contrato; a implementação vive nas views e nos componentes Livewire.

## Missão

Garantir que formulários e fluxos do painel Nexus sejam rápidos, claros e utilizáveis em desktop e mobile — especialmente para **Facilitadores** (filas de acesso, aprovações, reservas, eventos) e operação multi-regional.

## Padrões de campos

### Select com busca (`x-nexus.searchable-select`)
Todo campo de escolha usa este componente (listas curtas e longas).

- Aberto, mostra as primeiras opções e filtra enquanto se digita
- Busca sem acento; ↑ ↓ Enter Esc
- Alvos de toque ≥ 44px
- Placeholders em português: `Buscar sala...`, `Selecione...`
- Estado vazio: **"Nenhum resultado encontrado"**

### Campos obrigatórios
- Indicador `*` no label
- Mensagens curtas e acionáveis em português
- Em formulários com abas (EventForm): mostrar contagem de erros **por aba**

### Barra de progresso (`x-nexus.form-progress`)
No topo de cada formulário com **dois ou mais** campos obrigatórios para guardar. O formulário ocupa a largura do painel. No telemóvel os campos ficam numa coluna. A partir de `md`, um par divide a linha; a partir de `lg`, três campos do mesmo grupo (nome, e-mail e telefone, ou regional, administração e casa) dividem a linha. O campo que não tem par — texto longo, local, notas — ocupa a linha inteira, sem célula vazia ao lado. A barra, os títulos de secção e os botões ficam na linha inteira. O padrão é o já conhecido: barra da esquerda para a direita, “3 de 5”. Marcar com `data-progress-field` só o que a validação exige. Telefone, notas, complemento, ordem com valor inicial e mensagem livre não entram. Enquanto falta campo, o texto é “Faltam N campos”. Em 100%, “Tudo preenchido”. Confirmação de um único campo (motivo, senha para eliminar a conta, e-mail de recuperação) fica sem barra. A confirmação de presença já mostra os passos 1 e 2.

### Estados vazios
- Listas: `x-nexus.empty-state` com ícone + texto + CTA quando `can:create`
- Selects sem opções: hint + link para o cadastro pai (ex.: “Crie uma sala em Operação → Salas”)

### Selects dependentes (cascata)
- Regional → Administração → Casa de oração (`wire:model.live` + limpar filhos)
- Desabilitar filho até o pai estar preenchido

## Pedido de acesso (público)

- Rota: `/accesso/solicitar` (atalho `/acesso/solicitar`); link **Solicitar acesso** no login.
- Formulário em secções: dados pessoais; **onde** (regional *, administração, departamento *); **quem autoriza** (nome *) + mensagem *.
- Cascata regional → administração/departamento; `x-nexus.searchable-select` e `form-progress`.
- Fila Facilitador (`/access/requests`): mostrar regional, administração, departamento, quem autoriza e trecho da mensagem (cards abaixo de `md`).

## Chrome e produtividade

- **Contexto ativo** sempre visível no topbar (não só Dashboard/Profile)
- Painel: o bloco de listas de batismos resume **Para aprovação** e **Aprovadas**. O selo Publicado do evento não aparece no card de batismo da semana.
- **Command palette** (`Ctrl+K` / `/`) como acelerador; menu lateral continua canónico
- **Topbar (estilo OT)**: estrela para **favoritar** a página atual (sync na conta, máx. 8); dropdown **Fixadas**; **Atalhos** (Ir para + chords); **Telas recentes** (`localStorage`, máx. 8). Só URLs internas; pins não contornam permissão.
- **Menu lateral** (`x-nexus.sidebar`): o padrão é aberto, com os nomes. Em Perfil → Preferências da conta (ou no botão no rodapé do menu, em ecrã largo) a pessoa pode escolher **Minimizado**. Nesse modo, em `lg+`, fica uma faixa de ícones; o menu completo abre por cima do conteúdo ao passar o mouse, ao focar com o teclado, ou ao tocar numa secção. O conteúdo não muda de largura enquanto o menu está aberto. No telemóvel a gaveta continua com os nomes. Esc fecha o menu aberto por cima. Secções usam cabeçalhos planos (sem cartão); ramos com filete. Sem rótulo genérico «Menu».
- Ordem canónica: **Painel → Facilitador → Organização → Operação → Agenda → Secretaria**. Em Agenda, eixos ficam dentro de **Catálogo público**. **Audiências** só como legado. WhatsApp de avisos fica em Agenda (não no Facilitador). Secretaria agrupa Relatórios, Boletim e Canais.
- Atalhos: `g d/e/r/u`, `n e/r`, `?` cheatsheet — ignorar com foco em input
- Secção **Facilitador** com badges de pendências no **contexto ativo**. Quando visível: Pedidos e Aprovações não se repetem em Organização/Agenda; inclui Novo evento / Nova reserva / Calendário e **Reservas pendentes**.
- Contexto no topbar: Administração e Casa ficam inativos até o nível anterior estar escolhido, com o motivo no `title` do controle.
- **Tutoriais** (`resources/js/welcome-tour.js`, driver.js): correm na tela real e não gravam nada. Ficam em Ajuda → Tutoriais, na busca (Ctrl+K) e no botão **Como usar esta tela** (`x-nexus.screen-tour`). A lista segue a permissão da tela: quem não abre o módulo não vê o tutorial. Marcar cada alvo com `data-tour`. Telas com vários modos (Lista de batismos, cadastro de evento, lote) usam passos guiados: cada passo indica o seu modo, o tour troca de modo antes de o mostrar, abre o que está fechado e salta o que o acesso da pessoa não mostra. O progresso é contado por modo. Ao fechar, a tela volta ao modo e aos painéis de antes. Demonstração de cadastro preenche exemplo e desfaz ao sair. O tutorial de usuários explica os acessos escopados na lista (Editar abre a ficha) e, na ficha, destaca o painel real.

## Mobile

- Abaixo de `md` só a barra de ícones (64px) fica fixa no topo. O contexto e o título da página rolam com o conteúdo. A partir de `md` o topo inteiro volta a ser fixo.
- Contexto no telemóvel: uma linha “Contexto · regional · administração” que abre os três seletores. Abre sozinho quando falta a regional ou há erro.
- Gaveta do menu: no máximo 85% da largura, botão Fechar no topo, Esc e toque fora fecham, a página por trás não rola. Navegar fecha a gaveta. Expandir uma secção (Facilitador, Agenda, …) **não** fecha a gaveta. Menu minimizado (ícones) só aplica em `lg+`; no telemóvel a gaveta mantém nomes.
- O botão rápido de tema sai do topo abaixo de `sm`; o tema continua em **Aparência**. No telemóvel o menu Aparência é `fixed` com `left/right` de 0.5rem sob a topbar (não `absolute` no botão — evitava corte à esquerda), alvos `min-h-11`, grelha de cores em 1 coluna abaixo de `sm`, rótulos legíveis.
- Cores primárias (Aparência + preferências): catálogo em `config/nexus.php` (`ui.palettes` / `palette_meta`) via `NexusUi` e `x-nexus.palette-picker`. Arco-íris completo: Vermelho, Laranja, **Amarelo** (`#eab308`, CTAs amarelos com texto escuro — não dourado/marrom), Verde, Azul, **Anil**, Roxo (+ Rosa e variantes). **Marrom** é castanho real; o antigo swatch cinza passou a **Cinza**; **Preto** (`#0f172a`) para chrome neutro escuro. Pastéis distintos dos saturados: **Menta** ≠ Teal, **Lilás** (`#c084fc`) ≠ Roxo (`#7c3aed`), **Pêssego** ≠ Laranja; CTAs pastel/amarelo usam texto escuro. Lista com scroll quando o menu fica alto.
- Feedback (estilo SweetAlert2, **sem** o plugin): `x-nexus.alert` e diálogos `x-nexus.dialog` usam ícone circular com animação; toasts em `x-nexus.toast-stack` via `window.nexusToast(mensagem, { tone })` ou evento `nexus-toast` / Livewire `nexus-toast`. Flash `session('status')` mostra alerta na página e toast.
- Botões/segmentos **ativos** no painel usam `bg-primary-600` (seguem a cor escolhida), nunca `bg-slate-900` / preto fixo. Secundários continuam com borda neutra.
- Lista de eventos (`/agenda/events`): vistas (Semana, Lista, Mensal, Anual) e Ocorrências/Séries são segmentos numa calha cinza, cada um com ícone + rótulo. Período numa barra: setas anterior/seguinte (ícone, 44px, rótulo para leitor de ecrã), **Hoje** e o nome do período. Filtros num cartão; busca com lupa. Linhas e cartões mostram ícones de hora, tipo, local e quem atende; canais Boletim/WhatsApp com ícone; ações com ícone + rótulo (partial `event-row-actions`). Ícones vêm de `x-nexus.glyph` (traço 2px), nunca emoji.
- No telemóvel o cluster do topbar (favorito, atalhos, recentes, Aparência, conta) usa `gap-0.5` e ícones 44px para caber sem cortar o dropdown.
- Agenda no telemóvel abre na vista Agenda (dia a dia) quando a URL não fixa outra vista. Mensal continua disponível.
- Agenda abas de período: **Semana** / **Lista** / **Mensal** / **Anual**. Em Semana: alternar **Semana** / **15 dias**; grelha em largura total (scroll horizontal se precisar).
- Agenda: clique no dia (ou **Adicionar** / célula vazia da semana) abre **drawer** de criação rápida; clique no evento (com permissão) abre drawer de edição. **Abrir completo** vai ao formulário multi-aba. No telemóvel o drawer é bottom sheet (`max-h-[92dvh]`); em `sm+` painel lateral direito.
- Agenda: **Ocorrências** e **Séries**, e o filtro **Tipo**, ficam sempre visíveis em Semana, Lista, Mensal e Agenda (ocultos em modos anuais Quadros/Tabela/Gantt/Cronograma/Planejamento). Séries lista as séries da regional em qualquer vista; Ocorrências volta à vista escolhida. Situação e Canal continuam em Filtros no telemóvel.
- Agenda **eventos que já passaram** (fim ≤ agora; série = recorrência encerrada antes de hoje): cinzento sem ênfase em todas as vistas (sem riscado, que lê como cancelado). Onde há espaço (Agenda, Lista, Quadros, Conflitos) mostram o selo **Já passou**; nas grelhas apertadas (Mensal, Semana, Cronograma, Planejamento) vai em `title` + `sr-only`. Dias anteriores a hoje ficam com o número em cinzento. A caixa **Ocultar o que já passou** fica sempre visível ao lado de Tipo e persiste na URL (`ocultar_passados=1`).
- Agenda **modo de vista** (visível em Mensal, Agenda e Anual): **Calendário** / **Agenda** / **Quadros** / **Conflitos** / **Cronograma** / **Planejamento** (sempre visíveis; sem botão Avançado). Respeitam o período da aba (**Mensal** = só o mês; **Anual** = ano). Calendário = grelha do mês ou mural 12 meses; Agenda = lista dia a dia; Quadros = colunas; Conflitos = sobreposição no **mesmo local/sala**; Cronograma = cartões no tempo; Planejamento = Gantt gráfico. A aba **Lista** cobre a planilha (modo Tabela retirado).
- Listas com vários filtros: busca sempre visível; os outros filtros ficam atrás de “Filtros (N)” abaixo de `sm`.
- Abas de formulário longo (evento): grelha de 3 colunas no telemóvel, nunca faixa com scroll lateral.
- Cabeçalhos fixos dentro do conteúdo usam `max-md:top-16` para não ficarem sob a barra.
- Em ecrã de toque, links e botões dentro de tabelas têm 44px de altura (`pointer: coarse`).
- Inputs/botões `min-h-[44px]`
- Filtros `flex-col` → `lg:flex-row`
- Filas (acesso, aprovações, reservas): cards abaixo de `md`, não só tabela com scroll

## Moderação

- Aprovar/rejeitar: justificativa **obrigatória** + confirmação
- Confirmar a lista de batismos: cabeçalho com fundo clarinho (verde na confirmação, vermelho na negação) e título na cor de texto normal; no escuro o cartão fica escuro e o cabeçalho usa um tom fundo da mesma cor, sem texto claro sobre fundo claro. Corpo com ícone grande à esquerda e o texto à direita. Rodapé com Cancelar e a ação. Verificar e aprovar não pedem observação. Reprovar pede o que precisa ser ajustado. Nova revisão, atualizar a lista, aplicar período e restaurar períodos pedem confirmação porque refazem a revisão. Ocultar ou mostrar item ou secção não pede, porque desfaz no mesmo botão.
- Lista de batismos (painel): largura total do conteúdo (sem `max-w-5xl`). Barra de emissão com **Data da lista** + **Gerar / atualizar** em destaque; **Mais ações** (Rn, restaurar, PDF, Word) colapsada abaixo de `sm`. Sem regional no contexto: `x-nexus.alert`. Abas em grelha de 3 no telemóvel. Listagem em **1 coluna**; inclui sempre as secções de boletim (**Coletas especiais**, **Alterações**, **Avisos**), mesmo vazias. Por secção: **Período da secção** colapsado abaixo de `sm`; itens em **cards** abaixo de `md` e linha em `md+`; secção vazia usa `x-nexus.empty-state`. Tipografia operacional `text-sm` (não `text-xs`).
- Login: o link **Esqueci minha senha** fica debaixo do campo senha, com alvo de 44px, e abre **Recuperar senha**. O e-mail é texto simples, assunto **Redefinir senha no CCB Nexus**, com o endereço para definir a senha. A senha não vai no texto. O link abre **Nova senha** mesmo com alguém já autenticado. A recuperação não informa se o e-mail está cadastrado. O botão de login e o de recuperação enviam um pedido de cada vez. Nos formulários que definem senha nova (registo, nova senha, perfil e ficha do utilizador) a barra por baixo do campo mostra **Fraca**, **Média** ou **Forte**. Fraca não grava. Média cumpre 8 caracteres com maiúscula, minúscula, número e símbolo. Forte tem 12 caracteres. Enquanto a consulta de vazamentos não termina, a barra mostra **Analisando senha…**. Senha fraca ou vazada não grava: o botão de guardar fica desligado até a senha ser média ou forte e não constar em vazamentos. Login, confirmar a senha atual e eliminar a conta não mostram a barra, porque essa senha já existe.
- Usuários: a lista alterna o fundo das linhas. O nome abre **Ver acesso** (`/users/{id}`). **Ver acesso**, **Editar**, **Enviar link de senha** e **Personificar** ficam na mesma linha, cada um com ícone e rótulo, alvo de 44px. **Enviar link de senha** pede confirmação e não mostra a senha. **Personificar** pede o motivo do suporte (mínimo 10 caracteres) e troca a sessão para essa pessoa. A linha dessa pessoa fica âmbar enquanto o motivo está aberto. A faixa âmbar no topo mostra **Você** (conta de origem), **Vendo como** (nome, e-mail e âmbito) e **Nesta sessão** (tempo corrido e hora de início). **Encerrar** volta à conta de origem. **Sair** termina a sessão inteira.
- Secretaria — Avisos, Alterações de culto e Coletas especiais: formulário com labels visíveis (**Válido de**, **Válido até**, **Data da coleta**); lista na mesma página com **Editar**, busca, filtros (tipo/categoria/modo e vigência) e paginação da conta; sem regional no contexto, alerta e lista vazia explícitos. Avisos podem ser regionais (`administration_id` vazio) ou locais (adm ativa/atribuída). O cadastro só aparece na regional ativa. Na Lista de Batismos, entram quando a vigência **cruza o período da lista** (emissão → fim da janela dos eventos), não quando a data de emissão cai dentro da vigência; avisos permanentes entram sempre.
- Secretaria — **Grupos WhatsApp** (`/secretaria/grupos-whatsapp`): exige regional no contexto; **Editar** preenche o formulário; **Desativar** / **Reativar** controla se aparece na ficha do evento; **Remover** pede confirmação Nexus e apaga o grupo (e o vínculo com eventos). Sem regional: alerta. Lista vazia: `x-nexus.empty-state`.
- Agenda — **Notificações WhatsApp** (`/agenda/whatsapp`): fila operacional com busca, filtro de envio (Todos / Pendentes / Já enviados) e **Ocultar o que já passou** ligado por omissão (série só continua se ainda houver data futura ou o próprio início ainda não passou). Cada linha mostra a próxima data, o selo **Já passou** quando couber e o estado **Sem aviso** / **Rascunho** / **Enviado em … por …**. Cards abaixo de `md`. Marcar enviado pede confirmação Nexus. Aviso já enviado não se edita: gera-se um rascunho novo. Lista vazia: `x-nexus.empty-state`.
- Utilizadores — na edição: atalho **Ver acesso** para o detalhe só de leitura (telas e ações, permissões com nome em português, âmbito da casa e atribuições). Bloco **Acessos escopados** (papel + regional + adm opcional + tipos). Copy: cargos da igreja ≠ acessos ao sistema. A prévia distingue abrir a tela do que a pessoa pode fazer; ações em cada registro ainda dependem do âmbito e do contexto ativo. Super-administrador vê o aviso de que o acesso vem da marca.
- Evento — tipos dual (Reunião/Treinamento) mostram select **Administração (opcional)**; tipos só-regionais (Batismo/Ceia/Ensaio) não.
- Evento novo e editar: ao mudar a recorrência mensal, **Início** e **Fim** em Dados acompanham a regra enquanto essa data ainda não passou. A hora e o período permanecem. Se a pessoa alterar **Início**, **Fim** desloca-se pelo mesmo período (incluindo a virada da meia-noite). Data já encerrada não muda. O mesmo evento continua com **Editar**. O drawer rápido da agenda segue o mesmo período ao mudar o início.
- Confirmações e avisos usam o modal do Nexus (`x-nexus.dialog`). `wire:confirm` abre esse modal, com Cancelar e Confirmar; exclusão, remoção, rejeição e cancelamento usam o botão vermelho. Um aviso simples tem só OK. Não usar `alert`, `confirm` ou `prompt` do navegador. O corpo (ou o cabeçalho, se não houver texto extra) traz sempre um ícone: lixeira para excluir, foto riscada para remover foto, envelope para e-mail, proibido para cancelar, visto para aprovar, x para rejeitar, recarregar para página expirada, triângulo para aviso e círculo de informação para o restante. Alertas de página (`x-nexus.alert`) e mensagens curtas (`x-nexus.inline-message`) usam o mesmo conjunto e não ficam só em texto.
- Feedback toast/alert imediato

## Animações (`x-motion.*`)

Catálogo vivo em `/ui/animacoes`. Cada componente chama o método Livewire em `action` e funciona com teclado. Com «reduzir movimento» ligado no sistema, o estado continua visível pela cor e pelo texto.

- `submit-check`: salvar com resposta do servidor. O círculo gira e fecha em check; se o método devolve `false`, fica vermelho e treme.
- `hold-confirm` e `slide-confirm`: ação destrutiva ou irreversível sem modal. Enter confirma no teclado. Moderação continua a pedir justificativa (secção acima); estes não a substituem.
- `code-input`: o método recebe o código e devolve `true`/`false`. Errado treme, vibra e limpa as caixas.
- `heart`: alternar favorito/fixar, otimista, volta atrás se o método devolver `false`.
- `grow-next`: avançar para o passo seguinte de um fluxo, não para navegação comum do menu.
- `copy-button`: «Copiado» durante 1 segundo (`text` ou `from` com seletor do campo).
- `disabled-reason`: botão indisponível nunca fica mudo; `reason` diz o que falta. Desligado, remove `wire:*` e `x-on:*`.
- `speed-dial`: até 3 atalhos de criação; Esc fecha.
- `switch`: liga/desliga com `wire:model`.
- `glass-button`: só sobre foto ou fundo colorido, nunca em formulário comum.

## Referências

- Skill: `.cursor/skills/ccbnexus-ux-designer/SKILL.md`
- Regra: `.cursor/rules/20-livewire-ux.mdc`
- Layout: `resources/views/layouts/app.blade.php`
- Componentes: `resources/views/components/ui/`, `resources/views/components/nexus/` e `resources/views/components/motion/`
