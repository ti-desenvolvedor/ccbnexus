import { driver } from 'driver.js';
import 'driver.js/dist/driver.css';

const SIDEBAR_STEPS = [
    {
        selector: '[data-tour="dashboard"]',
        title: 'Painel',
        description: 'Seu ponto de partida. Volte aqui para ver o resumo do que acontece no seu escopo.',
    },
    {
        selector: '[data-sidebar-section="facilitator"] > .sidebar-root',
        title: 'Facilitador',
        description: 'As filas que esperam por você: pedidos de acesso, aprovações e reservas pendentes. O número mostra quantas há.',
    },
    {
        selector: '[data-sidebar-section="org"] > .sidebar-root',
        title: 'Organização',
        description: 'Regionais, administrações, casas de oração, usuários e papéis. Só aparece o que o seu acesso libera.',
    },
    {
        selector: '[data-sidebar-section="ops"] > .sidebar-root',
        title: 'Operação',
        description: 'Locais, salas, reservas e estacionamentos. Local e sala da outra regional não entram nos selects.',
    },
    {
        selector: '[data-sidebar-section="agenda"] > .sidebar-root',
        title: 'Agenda',
        description: 'Eventos, importação por planilha, catálogo público, aprovações e mensagens. Em cada tela, Como usar esta tela explica os botões.',
    },
    {
        selector: '[data-sidebar-section="secretaria"] > .sidebar-root',
        title: 'Secretaria',
        description: 'Lista de Batismos e Diversos, Relatório da agenda, Marcações, avisos do boletim e grupos de WhatsApp.',
    },
];

const TOPBAR_STEPS = [
    {
        selector: '[data-tour="search"]',
        title: 'Busca e comandos',
        description: 'Encontre qualquer página ou ação pelo nome. No teclado, use Ctrl+K de qualquer tela.',
    },
    {
        selector: '[data-tour="context"]',
        title: 'Contexto ativo',
        description: 'Regional, administração e casa em que você está trabalhando. Administração e casa só abrem depois do nível anterior. Listas e cadastros seguem esta escolha: conferir antes de gravar evita salvar na regional errada.',
    },
    {
        selector: '[data-tour="shortcuts"]',
        title: 'Páginas fixadas',
        description: 'Fixe as telas que você usa sempre para abrir com um clique. O atalho não libera tela que o seu acesso não abre.',
    },
    {
        selector: '[data-tour="help"]',
        title: 'Ajuda e tutoriais',
        description: 'Reveja este tour e os tutoriais das telas que você pode abrir. Cada um usa a tela real e não grava nada.',
    },
    {
        selector: '[data-tour="notifications"]',
        title: 'Notificações',
        description: 'Avisos de aprovações, reservas e importações concluídas.',
    },
    {
        selector: '[data-tour="appearance"]',
        title: 'Aparência',
        description: 'Tema claro ou escuro e a cor do painel. A escolha fica salva na sua conta.',
    },
    {
        selector: '[data-tour="account"]',
        title: 'Sua conta',
        description: 'Perfil, foto, saída e os tutoriais, que você pode rever a qualquer momento.',
    },
];

const EXAMPLE_TITLE = '[Exemplo] Reunião de jovens e menores';

function isDesktop() {
    return window.matchMedia('(min-width: 1024px)').matches;
}

function prefersReducedMotion() {
    return window.matchMedia('(prefers-reduced-motion: reduce)').matches;
}

function firstVisible(selector) {
    return Array.from(document.querySelectorAll(selector)).find((el) => el.getClientRects().length > 0) ?? null;
}

function toStep({ element, title, description, side, onHighlighted }) {
    return {
        element,
        onHighlighted,
        popover: {
            title,
            description,
            side: side ?? (element?.closest('.nexus-sidebar') ? 'right' : 'bottom'),
            align: 'start',
        },
    };
}

function resolve(steps) {
    return steps
        .map((step) => ({ ...step, element: step.selector ? firstVisible(step.selector) : undefined }))
        .filter((step) => !step.selector || step.element);
}

function panelSidebarSteps() {
    const present = SIDEBAR_STEPS.filter((step) => document.querySelector(step.selector));

    if (isDesktop()) {
        return resolve(present);
    }

    const toggle = firstVisible('[data-tour="menu-toggle"]');
    if (!toggle || present.length === 0) {
        return [];
    }

    return [{
        element: toggle,
        title: 'Menu',
        description: `Todas as áreas ficam aqui: ${present.map((step) => step.title).join(', ')}.`,
    }];
}

/**
 * Preenche campos do formulário para a demonstração e desfaz só o que a demonstração escreveu.
 */
function createFiller() {
    const touched = new Map();
    const timers = new Set();

    const emit = (el) => {
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    };

    const set = (id, value) => {
        const el = document.getElementById(id);
        if (!el) {
            return;
        }
        if (!touched.has(id)) {
            touched.set(id, { original: el.value, value });
        }
        touched.get(id).value = value;
        el.value = value;
        emit(el);
    };

    const type = (id, value) => {
        const el = document.getElementById(id);
        if (!el) {
            return;
        }
        if (el.value === value) {
            return;
        }
        if (prefersReducedMotion()) {
            set(id, value);
            return;
        }
        if (!touched.has(id)) {
            touched.set(id, { original: el.value, value });
        }
        let index = 0;
        const tick = () => {
            index += 1;
            el.value = value.slice(0, index);
            if (index >= value.length) {
                emit(el);
                return;
            }
            el.dispatchEvent(new Event('input', { bubbles: true }));
            const timer = setTimeout(() => {
                timers.delete(timer);
                tick();
            }, 32);
            timers.add(timer);
        };
        tick();
    };

    const restore = () => {
        timers.forEach((timer) => clearTimeout(timer));
        timers.clear();
        touched.forEach(({ original, value }, id) => {
            const el = document.getElementById(id);
            if (el && (el.value === value || value.startsWith(el.value))) {
                el.value = original;
                emit(el);
            }
        });
        touched.clear();
    };

    return { set, type, restore };
}

function nextSaturday(hours, minutes) {
    const date = new Date();
    const offset = (6 - date.getDay() + 7) % 7 || 7;
    date.setDate(date.getDate() + offset);
    date.setHours(hours, minutes, 0, 0);
    const pad = (n) => String(n).padStart(2, '0');

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;
}

const wait = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

function alpineData(selector) {
    const el = document.querySelector(selector);

    return el && window.Alpine ? window.Alpine.$data(el) : null;
}

function livewireMode(rootSelector, datasetKey, apply) {
    return {
        initial: null,
        root: () => document.querySelector(rootSelector),
        async show(value) {
            const root = this.root();
            if (!value || !root || root.dataset[datasetKey] === value) {
                return;
            }
            const component = window.Livewire?.find(root.getAttribute('wire:id'));
            await apply(component, value);
            for (let waited = 0; waited < 4000 && this.root()?.dataset[datasetKey] !== value; waited += 50) {
                await wait(50);
            }
        },
    };
}

function pageTour(selector, steps) {
    return {
        available: () => Boolean(document.querySelector(selector)),
        steps: () => resolve(steps),
    };
}

/**
 * A lista de batismos tem três modos no servidor (Listagem, Visualização, Versões).
 * O tutorial só troca o modo e abre painéis; não chama nenhuma ação que grave.
 */
const baptismList = {
    initialScreen: null,
    addSectionWasOpen: false,
    root: () => document.querySelector('[data-tour="baptism-page"]'),
    async show(screen) {
        const root = this.root();
        if (!screen || !root || root.dataset.tourScreen === screen) {
            return;
        }
        await window.Livewire?.find(root.getAttribute('wire:id'))?.setScreen(screen);
        for (let waited = 0; waited < 4000 && this.root()?.dataset.tourScreen !== screen; waited += 50) {
            await wait(50);
        }
    },
    setActions(open) {
        const data = alpineData('[data-tour="baptism-actions"]');
        if (data) {
            data.openActions = open;
        }
    },
    setShare(open) {
        const data = alpineData('[data-tour="baptism-share"]');
        if (data) {
            data.shareOpen = open;
        }
    },
    setAddSection(open) {
        const details = document.querySelector('[data-tour="baptism-add-section"]');
        if (details) {
            details.open = open;
        }
    },
};

const BAPTISM_SCREENS = { listagem: 'Listagem', visualizacao: 'Visualização', versoes: 'Versões' };

const BAPTISM_STEPS = [
    {
        screen: 'listagem',
        title: 'Lista de Batismos e Diversos',
        description: 'Vamos passar por cada parte desta tela: emissão, exportação, compartilhamento, verificação e aprovação, secções, pré-visualização e versões. O tutorial só mostra. Nada é gerado, alterado ou enviado. Partes que dependem do seu acesso ou de haver lista aparecem só quando existem.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-context"]',
        title: 'Regional da lista',
        description: 'A lista é sempre da regional do contexto ativo, no topo da tela. Trocar o contexto troca a lista que você vê e gera.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-modes"]',
        title: 'Três modos',
        description: 'Listagem, para montar e ajustar. Visualização, com as folhas A4 como saem no PDF e no Word. Versões, com todas as revisões da data. O tutorial passa pelos três.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-date"]',
        title: 'Data da lista',
        description: 'A data de emissão. Cada data tem as suas revisões (R00, R01…). Ao mudar a data, abre a lista daquela data, se já existir. O texto acima explica o período que entra por padrão.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-generate"]',
        title: 'Gerar / atualizar',
        description: 'Sem lista na data, cria a R00 com a agenda e o boletim a partir de hoje. Datas que já passaram saem do rascunho ao abrir, gerar ou aprovar; a lista aprovada fica como foi. Gerar de novo apaga as verificações e, se já estava aprovada, volta a rascunho. Na confirmação, pode pedir para as datas das secções voltarem ao padrão.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-actions"]',
        title: 'Ações da lista',
        description: 'Revisões, datas, exportação e compartilhamento. No telemóvel ficam no botão Mais ações.',
        before: () => baptismList.setActions(true),
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-new-revision"]',
        title: 'Nova revisão Rn',
        description: 'Guarda a revisão atual como está e começa a seguinte (R01, R02…) em rascunho, sem verificações. Use quando a lista já foi verificada ou aprovada e precisa mudar.',
        before: () => baptismList.setActions(true),
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-reset-periods"]',
        title: 'Atualizar datas',
        description: 'Volta o período de todas as secções ao padrão da data e gera a revisão de novo. Útil depois de mexer em períodos à mão. Pede confirmação.',
        before: () => baptismList.setActions(true),
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-pdf"]',
        title: 'Baixar PDF',
        description: 'O boletim oficial em A4, com a ordem, os modelos e as quebras escolhidos aqui. Só entra o que está visível.',
        before: () => baptismList.setActions(true),
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-pdf-highlight"]',
        title: 'Baixar PDF Destaque',
        description: 'O mesmo conteúdo com visual novo, pensado para enviar no WhatsApp e ler no telemóvel.',
        before: () => baptismList.setActions(true),
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-word"]',
        title: 'Baixar Word',
        description: 'O mesmo conteúdo em .docx, para quem precisa editar fora do sistema.',
        before: () => baptismList.setActions(true),
    },
    {
        screen: 'listagem',
        selector: '#baptism-share-panel',
        probe: '[data-tour="baptism-share"]',
        title: 'Compartilhar para revisão',
        description: 'Links públicos, sem login. A prévia vale 7 dias e mostra sempre a revisão mais recente da data. A versão aprovada vale 15 ou 30 dias, à escolha, e só existe depois de aprovar. Cada link tem Copiar, Abrir, Renovar e Revogar. Quem abre só vê e imprime, com marca d’água, e pode apontar ajustes na folha, que chegam aqui numerados.',
        side: 'left',
        settle: 260,
        before: () => {
            baptismList.setActions(true);
            baptismList.setShare(true);
        },
        after: () => baptismList.setShare(false),
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-annotations-banner"]',
        title: 'Ajustes em aberto',
        description: 'Quantos ajustes apontados pelo link ainda não foram resolvidos. Ver na folha mostra os pontos numerados; Ver a lista de ajustes leva ao painel onde se marca cada um como resolvido.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-pending"]',
        title: 'Para aprovar',
        description: 'Eventos que entram na lista mas ainda não foram publicados na agenda. Publique ou oculte estes itens antes de verificar e aprovar.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-verification"]',
        title: 'Verificação',
        description: 'Marcar verificado, quando o botão aparece, registra o seu nome e a hora em Quem verificou. Pode retirar depois. Fica bloqueado enquanto houver itens para aprovar.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-approval"]',
        title: 'Aprovação da publicação',
        description: 'Precisa de pelo menos uma verificação. Enviar para aprovação, Aprovar publicação e Reprovar só aparecem para quem escreve na secretaria. Depois de aprovada, a lista não acompanha mais a agenda; para mudar, a secretaria gera de novo ou abre uma revisão nova.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-summary"]',
        title: 'Resumo da revisão',
        description: 'Data, revisão e quantos itens estão ocultos. Em telas largas, Mostrar pré-visualização ao lado abre as folhas à direita. Ocultar todos Brás, quando o acesso escreve na secretaria, esconde de uma vez os itens do Brás.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-side-preview"]',
        title: 'Pré-visualização ao lado',
        description: 'As folhas acompanham cada mudança e saltam para a secção que você mexeu. Ampliar abre em tela cheia; o olho fecha o painel.',
        side: 'left',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-pdf-adjustments"]',
        title: 'Ajustes no PDF e no Word',
        description: 'O que esta lista tem diferente do padrão: ordem, modelos, quebras ou texto da coleta. Voltar tudo ao padrão, quando o acesso escreve, desfaz de uma vez.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-sort"]',
        title: 'Ordem das secções',
        description: 'Arraste uma secção pela pega ou use as setas. A ordem vale para o PDF, o Word e as próximas listas da regional. Voltar à ordem padrão aparece quando a ordem foi mudada.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-add-section"]',
        title: 'Adicionar secção',
        description: 'Dê secção própria a um tipo de evento já cadastrado, ou cadastre uma categoria nova, que vira tipo de evento marcado para o boletim. A secção fica para as próximas listas. Vazia, não sai no PDF e pode ser removida.',
        before: () => baptismList.setAddSection(true),
        after: () => baptismList.setAddSection(baptismList.addSectionWasOpen),
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-section-header"]',
        title: 'Cabeçalho da secção',
        description: 'O título como sai no boletim. Com permissão de edição, a pega arrasta e as setas sobem ou descem a secção.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-section-period"]',
        title: 'Período da secção',
        description: 'De e Até definem que eventos entram nesta secção. Aplicar período gera a revisão de novo com essas datas e pede confirmação.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-section-visibility"]',
        title: 'Ocultar secção',
        description: 'Tira a secção da visualização, do PDF e do Word sem apagar nada; eventos novos dela também entram ocultos. Mostrar todos aparece quando há itens ocultos e devolve todos.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-section-tools"]',
        title: 'Como a secção sai no papel',
        description: 'Quebra no PDF: automática, nova coluna ou nova página antes da secção. Layout: agrupado ou desagrupado. Modelo: tabela, tabela com descrição ou texto. Marcação: mostrar ou ocultar quem atende. A dica por baixo explica a escolha atual.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-section-default"]',
        title: 'Padrão da regional',
        description: 'Definir como padrão guarda o modelo e a marcação desta secção para as próximas listas da regional. Quando já é o padrão, aparece o visto verde.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-section-description"]',
        title: 'Descrição da secção',
        description: 'O texto abaixo do título no PDF e no Word, nos modelos com descrição e texto. Vazio, usa o texto do evento ou o padrão.',
    },
    {
        screen: 'listagem',
        selector: '[data-tour="baptism-item-toggle"]',
        title: 'Ocultar ou mostrar um item',
        description: 'Cada linha é um evento ou aviso. Ocultar tira só esta linha do boletim; ela fica esmaecida e volta com Mostrar. Linhas com fundo cinza são do mês seguinte.',
        side: 'left',
    },
    {
        screen: 'visualizacao',
        selector: '[data-tour="baptism-sheet"]',
        title: 'Visualização',
        description: 'As folhas A4 exatamente como saem no PDF e no Word: mesmas fontes, colunas e quebras, com o número de páginas. Só entra o que está visível. Pontos numerados em vermelho são ajustes apontados pelo link; passe o mouse para ler.',
        side: 'top',
    },
    {
        screen: 'visualizacao',
        selector: '[data-tour="baptism-sheet-expand"]',
        title: 'Ampliar',
        description: 'Abre as folhas em tela cheia para conferir com calma. Esc ou Reduzir voltam.',
    },
    {
        screen: 'visualizacao',
        selector: '[data-tour="baptism-annotations"]',
        title: 'Ajustes apontados',
        description: 'Cada ajuste tem o mesmo número do ponto na folha, com página, secção e autor. Quem escreve na secretaria marca como Resolvido ou Reabrir.',
    },
    {
        screen: 'visualizacao',
        selector: '[data-tour="baptism-closing-note"]',
        title: 'Texto da coleta única',
        description: 'O texto do fim do boletim. Editar texto, quando o acesso escreve, vale para esta lista e passa às próximas revisões; Voltar ao texto padrão desfaz.',
    },
    {
        screen: 'versoes',
        selector: '[data-tour="baptism-revisions"]',
        title: 'Versões da lista',
        description: 'Todas as revisões da data, com o estado: Rascunho, Em conferência, Validada ou Arquivada. Aberta marca a que está na tela.',
    },
    {
        screen: 'versoes',
        selector: '[data-tour="baptism-revision-actions"]',
        title: 'Abrir ou excluir',
        description: 'Abrir listagem leva a essa revisão. Excluir, para quem pode, pede o motivo e fica registrado.',
    },
    {
        screen: 'versoes',
        selector: '[data-tour="baptism-deleted"]',
        title: 'Listas excluídas',
        description: 'Só quem pode excluir vê esta área. Restaurar devolve a revisão às versões como estava.',
    },
    {
        screen: 'listagem',
        title: 'Pronto',
        description: 'Voltamos à Listagem. O tutorial fica em Como usar esta tela, no topo, e em Ajuda.',
    },
];

function stepPresent(step, selector = step.selector) {
    return !selector || Boolean(firstVisible(selector));
}

/**
 * Navegação que troca o modo da lista antes de cada passo e salta o que não existe para este acesso.
 */
function guidedNavigation(steps, tour) {
    let busy = false;

    const go = async (direction) => {
        if (busy || !active) {
            return;
        }
        busy = true;
        const from = active.getActiveIndex() ?? 0;
        try {
            steps[from]?.after?.();
            for (let i = from + direction; i >= 0 && i < steps.length; i += direction) {
                const step = steps[i];
                await tour.showScreen(step.screen);
                step.before?.();
                await wait(step.settle ?? 60);
                if (!active) {
                    return;
                }
                if (stepPresent(step)) {
                    active.moveTo(i);
                    return;
                }
                step.after?.();
            }
        } finally {
            busy = false;
        }
    };

    return {
        onNextClick: () => {
            if (active?.isLastStep()) {
                active.destroy();
                return;
            }
            go(1);
        },
        onPrevClick: () => go(-1),
        onPopoverRender: (popover, { state }) => {
            const screen = steps[state.activeIndex]?.screen;
            const same = steps
                .map((step, index) => ({ step, index }))
                .filter(({ step }) => step.selector && step.screen === screen && stepPresent(step, step.probe ?? step.selector));
            const position = same.findIndex(({ index }) => index === state.activeIndex);
            popover.progress.textContent = position >= 0 && tour.screenLabels?.[screen]
                ? `${tour.screenLabels[screen]} · ${position + 1} de ${same.length}`
                : '';
        },
    };
}

function toGuidedStep(step) {
    return {
        element: step.selector ? () => firstVisible(step.selector) : undefined,
        onHighlighted: step.onHighlighted,
        popover: {
            title: step.title,
            description: step.description,
            side: step.side ?? 'bottom',
            align: 'start',
        },
    };
}

const eventForm = livewireMode('[data-tour="event-form"]', 'tourTab', (component, tab) => component?.set('tab', tab));
const bulkEdit = livewireMode('[data-tour="bulk-edit-page"]', 'tourMode', (component, mode) => component?.call('setMode', mode));
const bulkDelete = livewireMode('[data-tour="bulk-delete-page"]', 'tourTab', (component, tab) => component?.call('setTab', tab));

function eventFormIsLive() {
    return document.querySelector('[data-tour="event-form"]')?.dataset.tourLive === '1';
}

function eventCreateSteps(filler) {
    const live = eventFormIsLive();
    const fill = (action) => {
        if (!live) {
            action();
        }
    };

    return [
        {
            screen: 'main',
            title: live ? 'Este evento' : 'Cadastrar um evento',
            description: live
                ? 'Vamos percorrer o formulário real deste evento. Nada é alterado nem salvo. Ao fechar, a aba volta ao que estava.'
                : 'Vamos percorrer o formulário real com um exemplo. Nada é salvo. Ao fechar, os campos de exemplo são apagados e a aba volta ao que estava.',
        },
        {
            screen: 'main',
            selector: '[data-tour="event-duplicate"]',
            title: 'Cópia de outro evento',
            description: 'Duplicar abre este formulário preenchido, sempre como evento único em rascunho. Mude o dia, o horário ou o que for diferente. O original não muda. O sistema recusa cópia no mesmo início, local e sala.',
        },
        {
            screen: 'main',
            selector: '[data-tour="event-title"]',
            title: 'Título',
            description: 'Use um nome que a secretaria e os irmãos reconheçam na agenda e no boletim.',
            onHighlighted: () => fill(() => filler.type('event-title', EXAMPLE_TITLE)),
        },
        {
            screen: 'main',
            selector: '[data-tour="event-regional"]',
            title: 'Regional',
            description: 'Vem do contexto ativo. O evento pertence a esta regional e só aparece para quem tem acesso a ela.',
        },
        {
            screen: 'main',
            selector: '[data-tour="event-type"]',
            title: 'Tipo do evento',
            description: 'Santa Ceia, Batismo, Reunião e outros. O tipo define as regras: se precisa de aprovação, se pode ter administração dona e o modelo de aviso.',
        },
        {
            screen: 'main',
            selector: '[data-tour="event-format"]',
            title: 'Formato',
            description: 'Presencial, somente online ou híbrido. Somente online limpa local e sala ao salvar.',
        },
        {
            screen: 'main',
            selector: '[data-tour="event-starts"]',
            title: 'Início',
            description: live
                ? 'Início deste evento. O tutorial não muda a data. Se mudar o início, o fim acompanha o mesmo período.'
                : 'Preenchemos o próximo sábado às 19h30 como exemplo. Se mudar o início, o fim acompanha o mesmo período.',
            onHighlighted: () => fill(() => filler.set('event-starts', nextSaturday(19, 30))),
        },
        {
            screen: 'main',
            selector: '[data-tour="event-ends"]',
            title: 'Fim',
            description: live
                ? 'Fim deste evento. Precisa ser depois do início. O tutorial não muda o horário. É com este intervalo que o sistema verifica conflito de sala.'
                : 'Precisa ser depois do início. É com este intervalo que o sistema verifica conflito de sala.',
            onHighlighted: () => fill(() => filler.set('event-ends', nextSaturday(21, 0))),
        },
        {
            screen: 'main',
            selector: '[data-tour="event-attendant"]',
            title: 'Quem atende',
            description: 'Pessoa do ministério já cadastrada nesta regional, a mesma lista das marcações. Numa série, este campo vale para a primeira data; as outras se marcam na aba Recorrência.',
        },
        {
            screen: 'main',
            selector: '[data-tour="event-bulletin-audience"]',
            title: 'Público na lista de batismos',
            description: 'Texto que sai no boletim para este evento. Vazio usa o padrão do tipo. Reuniões do mesmo tipo com públicos diferentes saem em grupos.',
        },
        {
            screen: 'main',
            selector: '[data-tour="event-tabs"]',
            title: 'As outras abas',
            description: 'O tutorial abre Local, Público, Recorrência, Estrutura e Avisos. Se uma aba tiver erro, ela mostra quantos.',
        },
        {
            screen: 'local',
            selector: '[data-tour="event-local"]',
            title: 'Local e sala',
            description: 'Só entram locais e salas da administração ou regional em contexto. O sistema recusa horário sobreposto na mesma sala.',
        },
        {
            screen: 'audience',
            selector: '[data-tour="event-audience"]',
            title: 'Público',
            description: 'Cargos do catálogo visível nesta regional. Atalhos de grupo ou subgrupo marcam os cargos filhos. Não mistura cargo de outra regional.',
        },
        {
            screen: 'recurrence',
            selector: '[data-tour="event-recurrence"]',
            title: 'Recorrência',
            description: 'Único, semanal, mensal ou anual. A prévia mostra quantas datas serão criadas. Para mudar só uma data, use Alterar só esta data: remarcar, cancelar ou voltar à série pede motivo.',
        },
        {
            screen: 'recurrence',
            selector: '[data-tour="event-series-dates"]',
            title: 'Próximas datas da série',
            description: 'Quem atende em cada data salva na hora. Alterar só esta data não mexe nas outras. A lista Datas alteradas guarda o que já foi remarcado ou cancelado.',
        },
        {
            screen: 'structure',
            selector: '[data-tour="event-structure"]',
            title: 'Estrutura',
            description: 'Som, audiovisual, estacionamento, refeições, enfermagem, Libras e previsão de participantes. Serve à secretaria, à cantina e à infraestrutura.',
        },
        {
            screen: 'people',
            selector: '[data-tour="event-notices"]',
            title: 'Avisos',
            description: 'Entra na lista de batismos e, se o WhatsApp estiver ligado, escolhe o modelo e os grupos. A cor vale no relatório anual da agenda.',
        },
        {
            screen: 'people',
            selector: '[data-tour="event-actions"]',
            title: 'Salvar ou enviar',
            description: 'Salvar rascunho guarda sem publicar. Publicar, ou Enviar para aprovação quando você não aprova eventos, manda o evento para a agenda ou para a fila. Esta demonstração não clica em nenhum desses botões.',
            side: 'top',
        },
        {
            screen: 'main',
            title: 'Pronto para o seu',
            description: live
                ? 'Nada foi alterado. Para um cadastro novo, use Novo evento e Ver demonstração, ou Ajuda.'
                : 'Ao concluir, o exemplo sai do formulário. Preencha com os dados reais e salve. Esta demonstração fica em Ajuda e em Ver demonstração, no topo do cadastro.',
        },
    ];
}

const TOURS = {
    'baptism-list': {
        guided: true,
        screenLabels: BAPTISM_SCREENS,
        available: () => Boolean(baptismList.root()),
        showScreen: (screen) => baptismList.show(screen),
        prepare: async () => {
            baptismList.initialScreen = baptismList.root()?.dataset.tourScreen ?? 'listagem';
            baptismList.addSectionWasOpen = Boolean(document.querySelector('[data-tour="baptism-add-section"]')?.open);
            await baptismList.show('listagem');
        },
        steps: () => BAPTISM_STEPS,
        onEnd: () => {
            baptismList.setShare(false);
            baptismList.setActions(false);
            baptismList.setAddSection(baptismList.addSectionWasOpen);
            baptismList.show(baptismList.initialScreen);
        },
    },
    panel: {
        available: () => true,
        steps: () => [
            ...panelSidebarSteps(),
            ...resolve(TOPBAR_STEPS),
            {
                title: 'Tudo pronto',
                description: 'Comece pelo contexto ativo e use a busca quando não souber onde algo fica. Os tutoriais de cada tela ficam em Ajuda, só com o que o seu acesso abre.',
            },
        ],
    },
    'event-create': {
        guided: true,
        screenLabels: {
            main: 'Dados',
            local: 'Local',
            audience: 'Público',
            recurrence: 'Recorrência',
            structure: 'Estrutura',
            people: 'Avisos',
        },
        available: () => Boolean(document.querySelector('[data-tour="event-form"]')),
        showScreen: (screen) => eventForm.show(screen),
        prepare: async () => {
            eventForm.initial = eventForm.root()?.dataset.tourTab ?? 'main';
            await eventForm.show('main');
        },
        steps: (filler) => eventCreateSteps(filler),
        onEnd: (filler) => {
            filler.restore();
            eventForm.show(eventForm.initial ?? 'main');
        },
    },
    'agenda-events': pageTour('[data-tour="agenda-page"]', [
        {
            title: 'Agenda',
            description: 'Esta tela lista os eventos da regional do contexto. O tutorial só mostra. Nada é criado, duplicado, cancelado ou excluído.',
        },
        {
            selector: '[data-tour="agenda-context"]',
            title: 'Contexto',
            description: 'Sem regional no topo, a lista mostra todas as regionais do seu acesso. Escolha a regional antes de sincronizar o calendário ou gravar.',
        },
        {
            selector: '[data-tour="agenda-views"]',
            title: 'Vistas',
            description: 'Lista, Semana, Mensal e Anual. A lista é o ponto de partida. Cada vista guarda o período e os filtros para você voltar ao mesmo ponto.',
        },
        {
            selector: '[data-tour="agenda-tools"]',
            title: 'Ações da agenda',
            description: 'Relatório na Secretaria, editar ou excluir em lote e sincronizar feriados aparecem só para quem tem essa permissão.',
        },
        {
            selector: '[data-tour="agenda-period"]',
            title: 'Período',
            description: 'Anterior, seguinte e Hoje. Na lista, De e Até recortam o intervalo. Na semana, dá para ver 7 ou 15 dias.',
        },
        {
            selector: '[data-tour="agenda-filters"]',
            title: 'Busca e filtros',
            description: 'Busca pelo título. Ocorrências mostra cada data; Séries mostra a regra. Ocultar o que já passou esconde o que já terminou, sem tratar como cancelado.',
        },
        {
            selector: '[data-tour="agenda-pending"]',
            title: 'Para aprovar',
            description: 'Eventos pendentes nesta vista. A decisão continua na fila de Aprovações, com justificativa.',
        },
        {
            selector: '[data-tour="agenda-results"]',
            title: 'Lista de eventos',
            description: 'Quando não há evento no período, o vazio explica o filtro. Com eventos, cada linha mostra só as ações do seu acesso.',
        },
        {
            selector: '[data-tour="agenda-row-actions"]',
            title: 'Ações da linha',
            description: 'Editar, Duplicar e Esta data só aparecem se o seu acesso libera. Duplicar abre um rascunho novo. Esta data remarca ou cancela só aquele dia, com motivo. Não use Editar a série para mudar um único dia.',
            side: 'left',
        },
        {
            title: 'Pronto',
            description: 'O tutorial fica em Como usar esta tela e em Ajuda. Cadastro, lote e importação têm tutoriais próprios.',
        },
    ]),
    'event-bulk-edit': {
        guided: true,
        screenLabels: { audience: 'Público na lista', structure: 'Estrutura', notices: 'Avisos' },
        available: () => Boolean(bulkEdit.root()),
        showScreen: (screen) => bulkEdit.show(screen),
        prepare: async () => {
            bulkEdit.initial = bulkEdit.root()?.dataset.tourMode ?? 'audience';
            await bulkEdit.show('audience');
        },
        steps: () => [
            {
                screen: 'audience',
                title: 'Editar em lote',
                description: 'Muda vários eventos da regional ativa de uma vez. Só altera o que você escolher. Série leva a mudança para todas as datas. Este tutorial não aplica nada.',
            },
            {
                screen: 'audience',
                selector: '[data-tour="bulk-edit-modes"]',
                title: 'O que mudar',
                description: 'Público na lista, Estrutura ou Avisos. Trocar o modo limpa a seleção, para não aplicar a mudança errada.',
            },
            {
                screen: 'audience',
                selector: '[data-tour="bulk-edit-filters"]',
                title: 'Buscar eventos',
                description: 'Título ou local, tipo e período. No modo Público na lista só entram RCO, RMA, RLA e RLM que você pode editar.',
            },
            {
                screen: 'audience',
                selector: '[data-tour="bulk-edit-fields"]',
                title: 'Texto do público',
                description: 'Escreva o texto ou deixe vazio para cada evento voltar ao padrão do tipo.',
            },
            {
                screen: 'structure',
                selector: '[data-tour="bulk-edit-fields"]',
                title: 'Estrutura',
                description: 'Manter, Sim ou Não em cada item. Manter deixa o evento como está. Sem refeições, os itens de refeição saem.',
            },
            {
                screen: 'notices',
                selector: '[data-tour="bulk-edit-fields"]',
                title: 'Avisos',
                description: 'Lista de batismos, WhatsApp, modelo, cor do relatório e grupos. Trocar grupos substitui os de cada evento marcado.',
            },
            {
                screen: 'notices',
                selector: '[data-tour="bulk-edit-apply"]',
                title: 'Aplicar',
                description: 'Marque os eventos, confira a contagem e confirme. Sem seleção o botão fica desligado. Evento de outra regional não entra.',
            },
            {
                screen: 'audience',
                selector: '[data-tour="bulk-edit-empty"]',
                title: 'Nenhum evento',
                description: 'Se a busca não achar nada, ajuste tipo ou período. Sem regional no topo a lista fica vazia de propósito.',
            },
            {
                screen: 'audience',
                title: 'Pronto',
                description: 'Nada foi aplicado. Volte à agenda pelo botão do topo.',
            },
        ],
        onEnd: () => bulkEdit.show(bulkEdit.initial ?? 'audience'),
    },
    'event-bulk-delete': {
        guided: true,
        screenLabels: { busca: 'Buscar', duplicados: 'Duplicados' },
        available: () => Boolean(bulkDelete.root()),
        showScreen: (screen) => bulkDelete.show(screen),
        prepare: async () => {
            bulkDelete.initial = bulkDelete.root()?.dataset.tourTab ?? 'busca';
            await bulkDelete.show('busca');
        },
        steps: () => [
            {
                screen: 'busca',
                title: 'Excluir em lote',
                description: 'Busca e marca eventos da regional ativa, ou acha cópias do mesmo evento. A exclusão é definitiva. Este tutorial não exclui nada.',
            },
            {
                screen: 'busca',
                selector: '[data-tour="bulk-delete-tabs"]',
                title: 'Buscar ou duplicados',
                description: 'Buscar filtra por título, tipo e período. Duplicados agrupa o mesmo evento repetido, para você escolher o que fica.',
            },
            {
                screen: 'busca',
                selector: '[data-tour="bulk-delete-filters"]',
                title: 'Filtros',
                description: 'Sem regional no topo a busca não lista. Só aparecem eventos que você pode excluir nesta regional.',
            },
            {
                screen: 'duplicados',
                selector: '[data-tour="bulk-delete-tabs"]',
                title: 'Duplicados',
                description: 'Use quando a importação ou o cadastro repetiu o mesmo culto. Confira data, local e título antes de marcar.',
            },
            {
                screen: 'busca',
                selector: '[data-tour="bulk-delete-confirm"]',
                title: 'Motivo e confirmação',
                description: 'A exclusão pede o motivo, que fica na auditoria. Séries levam todas as datas. Os eventos saem da agenda, da lista em rascunho e dos relatórios.',
            },
            {
                screen: 'busca',
                selector: '[data-tour="bulk-delete-empty"]',
                title: 'Nenhum evento',
                description: 'Se a busca não achar nada, ajuste tipo ou período. Sem regional no topo a lista não aparece.',
            },
            {
                screen: 'busca',
                title: 'Pronto',
                description: 'Nada foi excluído. Para mudar só o público, a estrutura ou os avisos, use Editar em lote.',
            },
        ],
        onEnd: () => bulkDelete.show(bulkDelete.initial ?? 'busca'),
    },
    'event-import': pageTour('[data-tour="import-page"]', [
        {
            title: 'Importar eventos',
            description: 'Envie a planilha, acompanhe a leitura, revise cada linha e decida os conflitos. Nada entra na agenda antes da confirmação. Este tutorial não envia arquivo.',
        },
        {
            selector: '[data-tour="import-steps"]',
            title: 'Quatro etapas',
            description: 'Enviar, ler, revisar e importar. Dá para cancelar enquanto o lote ainda não foi confirmado.',
        },
        {
            selector: '[data-tour="import-drop"]',
            title: 'Planilha',
            description: 'Arquivo .xlsx ou .csv da regional ativa. Sem regional no topo o envio fica bloqueado, para não gravar no contexto errado.',
        },
        {
            selector: '[data-tour="import-template"]',
            title: 'Modelo da regional',
            description: 'Baixe o modelo com um exemplo de cada tipo e a aba de casas, locais, salas e cargos válidos. A chave externa evita duplicar no reenvio.',
        },
        {
            selector: '[data-tour="import-start"]',
            title: 'Ler planilha',
            description: 'Só depois do arquivo escolhido. A leitura valida linha a linha e não grava evento ainda.',
        },
        {
            selector: '[data-tour="import-review"]',
            title: 'Revisar conflitos',
            description: 'Quando houver lote em revisão: manter, substituir ou editar a linha. Evento igual ao que já existe pede essa decisão.',
        },
        {
            selector: '[data-tour="import-confirm"]',
            title: 'Confirmar',
            description: 'A confirmação pede justificativa e grava. O histórico guarda quem enviou, quem confirmou e o antes e depois de cada substituição.',
        },
        {
            selector: '[data-tour="import-history"]',
            title: 'Histórico',
            description: 'Importações anteriores da regional. Contatos e exportação para Google ficam de fora deste fluxo.',
        },
        {
            title: 'Pronto',
            description: 'Nenhum arquivo foi enviado. Use o modelo da regional antes da primeira planilha real.',
        },
    ]),
    reservations: pageTour('[data-tour="reservations-page"]', [
        {
            title: 'Reservas de salas',
            description: 'Pedidos de sala da sua regional. O sistema impede dois horários sobrepostos na mesma sala. Este tutorial não cria, aprova nem cancela.',
        },
        {
            selector: '[data-tour="reservations-actions"]',
            title: 'Nova reserva e calendário',
            description: 'O calendário mostra o que já está ocupado. Nova reserva, quando o seu acesso libera, pede sala, título, início, fim e, se quiser, minutos de montagem e desmontagem.',
        },
        {
            selector: '[data-tour="reservations-note"]',
            title: 'Justificativa',
            description: 'Aprovar ou rejeitar, quando o seu acesso libera, exige este texto. Sem justificativa a decisão não segue.',
        },
        {
            selector: '[data-tour="reservations-list"]',
            title: 'Lista',
            description: 'Cada linha tem sala, horário e estado. Pendente espera quem aprova. Sem reserva, o vazio aponta Nova reserva só para quem pode pedir.',
        },
        {
            selector: '[data-tour="reservations-empty"]',
            title: 'Nenhuma reserva',
            description: 'Quando ainda não há pedido nesta regional, o vazio leva a Nova reserva se o seu acesso libera. Confira o calendário antes de pedir.',
        },
        {
            selector: '[data-tour="reservations-decide"]',
            title: 'Aprovar, rejeitar ou cancelar',
            description: 'Só quem pode aprovar vê Aprovar e Rejeitar. Cancelar pede permissão própria. Sala de outra regional não aparece.',
        },
        {
            title: 'Pronto',
            description: 'Antes de pedir, confira o calendário. Conflito na mesma sala é recusado.',
        },
    ]),
    'access-requests': pageTour('[data-tour="access-page"]', [
        {
            title: 'Pedidos de acesso',
            description: 'Pedidos públicos da sua regional. Pedido de outra regional não entra nesta fila. O tutorial não aprova nem rejeita.',
        },
        {
            selector: '[data-tour="access-note"]',
            title: 'Justificativa obrigatória',
            description: 'Escreva o motivo antes de Aprovar ou Rejeitar. Sem texto a decisão não é aceita.',
        },
        {
            selector: '[data-tour="access-list"]',
            title: 'O que conferir',
            description: 'Nome, onde (regional e administração), departamento, quem autoriza e a mensagem. No telemóvel cada pedido vira um cartão.',
        },
        {
            selector: '[data-tour="access-decide"]',
            title: 'Aprovar ou rejeitar',
            description: 'Aprovar libera o acesso no âmbito pedido. Rejeitar encerra o pedido. Pedido já aprovado pode reenviar o e-mail de boas-vindas.',
        },
        {
            selector: '[data-tour="access-empty"]',
            title: 'Sem pedidos',
            description: 'Quando a fila está vazia, os novos pedidos públicos aparecem aqui.',
        },
        {
            title: 'Pronto',
            description: 'Confira o âmbito antes de aprovar. Acesso na regional errada vaza o que a pessoa pode ver.',
        },
    ]),
    approvals: pageTour('[data-tour="approvals-page"]', [
        {
            title: 'Fila de aprovações',
            description: 'Eventos enviados para aprovação na sua regional. O tutorial não publica nem rejeita.',
        },
        {
            selector: '[data-tour="approvals-list"]',
            title: 'O pedido',
            description: 'Título, data, local e quem pediu. Sem pendência, o vazio diz que a fila está livre.',
        },
        {
            selector: '[data-tour="approvals-empty"]',
            title: 'Nada pendente',
            description: 'Fila vazia: não há culto desta regional esperando decisão. Evento de outra regional não entra aqui.',
        },
        {
            selector: '[data-tour="approvals-note"]',
            title: 'Justificativa',
            description: 'Cada pedido tem o seu campo. Aprovar publica o evento. Rejeitar deixa fora da agenda publicada.',
        },
        {
            selector: '[data-tour="approvals-decide"]',
            title: 'Aprovar ou rejeitar',
            description: 'Os dois pedem confirmação. Evento de outra regional não aparece nesta fila.',
        },
        {
            title: 'Pronto',
            description: 'A lista de batismos e o WhatsApp seguem o que foi marcado no evento, depois de publicado.',
        },
    ]),
    'agenda-report': pageTour('[data-tour="agenda-report-page"]', [
        {
            title: 'Relatório da agenda',
            description: 'Caderno anual em PDF: capa, índice, listagem, um calendário por mês e anotações. O tutorial não gera, não confere e não aprova.',
        },
        {
            selector: '[data-tour="agenda-report-context"]',
            title: 'Contexto e ano',
            description: 'O caderno é da regional, ou da administração se ela estiver no topo. Troque o ano nas abas. Sem regional, gerar fica bloqueado.',
        },
        {
            selector: '[data-tour="agenda-report-config"]',
            title: 'Configuração',
            description: 'Título, tipo, situação, canal, o que entra no caderno, páginas, feriados, legenda e o texto das cores. Quem gera usa isto na próxima revisão; quem só consulta vê a configuração.',
        },
        {
            selector: '[data-tour="agenda-report-events"]',
            title: 'Quais eventos entram',
            description: 'Escolher quais eventos entram tira do caderno o que não deve sair. Evento que se repete sai ou entra com todas as datas.',
        },
        {
            selector: '[data-tour="agenda-report-generate"]',
            title: 'Gerar ou atualizar',
            description: 'Quem pode gerar cria uma revisão com cópia congelada dos dados. Atualizar refaz o rascunho sem criar outra. Se gerar estiver bloqueado, o seu acesso só vê e confere.',
        },
        {
            selector: '[data-tour="agenda-report-revisions"]',
            title: 'Revisões',
            description: 'Cada revisão tem estado: rascunho, reprovada ou aprovada. Excluir, para quem pode, pede o motivo na aprovada e fica registrado. Sem revisão, o vazio explica se você pode gerar ou se a secretaria ainda vai gerar.',
        },
        {
            selector: '[data-tour="agenda-report-sheet"]',
            title: 'Folha',
            description: 'A prévia ao lado, ou abaixo no telemóvel, é o PDF. Sem revisão, a folha explica que ainda não há caderno.',
        },
        {
            selector: '[data-tour="agenda-report-review"]',
            title: 'Conferir e aprovar',
            description: 'Conferir e aprovar só aparecem para quem o acesso libera. Aprovar exige pelo menos uma conferência. Reprovar pede o que ajustar. Revisão aprovada não muda mais.',
        },
        {
            selector: '[data-tour="agenda-report-share"]',
            title: 'Compartilhar',
            description: 'Links públicos de prévia e de versão aprovada, no mesmo padrão da lista de batismos. Quem abre só vê e imprime.',
        },
        {
            title: 'Pronto',
            description: 'Na Agenda, o botão Relatório na Secretaria traz você de volta a esta tela.',
        },
    ]),
    markings: pageTour('[data-tour="markings-page"]', [
        {
            title: 'Relatório de marcações',
            description: 'Quem atende em cada evento do período, a partir de hoje. O tutorial não marca nem cadastra pessoa.',
        },
        {
            selector: '[data-tour="markings-missing"]',
            title: 'O que falta',
            description: 'O número no topo conta eventos sem quem atende. Excel e PDF exportam o recorte atual.',
        },
        {
            selector: '[data-tour="markings-register"]',
            title: 'Cadastrar quem atende',
            description: 'Abre o cadastro da pessoa do ministério nesta regional. Sem cargo de ministério no catálogo, cadastre Ancião, Diácono e os demais antes.',
        },
        {
            selector: '[data-tour="markings-filters"]',
            title: 'Tipos e período',
            description: 'Os tipos padrão já vêm marcados. Dá para acrescentar outro tipo e recortar De e Até. Falta marcar mostra só o que ainda não tem pessoa.',
        },
        {
            selector: '[data-tour="markings-list"]',
            title: 'Lista',
            description: 'Agrupada por tipo e data. Cadastrar ou Trocar, quando o seu acesso libera, grava quem atende. Abrir leva ao evento. Sem linha no período, o vazio pede outro filtro.',
        },
        {
            title: 'Pronto',
            description: 'Numa série, marque quem atende em cada data na aba Recorrência do evento.',
        },
    ]),
    'secretaria-bulletin': pageTour('[data-tour="notices-page"]', [
        {
            title: 'Avisos do boletim',
            description: 'Textos que entram na Lista de Batismos e Diversos. Alterações de culto e coletas especiais ficam nas telas ao lado, com a mesma ideia de vigência. O tutorial não salva.',
        },
        {
            selector: '[data-tour="notices-context"]',
            title: 'Regional',
            description: 'Sem regional no topo a lista fica vazia. O aviso só vale nesta regional.',
        },
        {
            selector: '[data-tour="notices-form"]',
            title: 'Cadastro',
            description: 'Título, texto, Válido de e Válido até. Gravar só segue se o seu acesso escreve na secretaria. Aviso permanente entra em todas as listas. Os demais entram quando a vigência cruza o período da lista, não a data de emissão.',
        },
        {
            selector: '[data-tour="notices-list"]',
            title: 'Lista',
            description: 'Editar reabre o aviso quando o seu acesso escreve. Busca e filtros separam tipo e vigência. Sem aviso, o vazio aponta o formulário.',
        },
        {
            title: 'Pronto',
            description: 'Depois que a secretaria gravar, a lista em rascunho precisa ser gerada de novo para o aviso aparecer. Lista aprovada não muda.',
        },
    ]),
    'whatsapp-groups': pageTour('[data-tour="wa-groups-page"]', [
        {
            title: 'Grupos WhatsApp',
            description: 'Destinos do aviso de evento nesta regional. O tutorial não grava, não desativa e não remove.',
        },
        {
            selector: '[data-tour="wa-groups-context"]',
            title: 'Regional',
            description: 'Sem regional no topo o cadastro some. Grupo de outra regional não aparece aqui.',
        },
        {
            selector: '[data-tour="wa-groups-form"]',
            title: 'Nome e dica',
            description: 'O nome é o que aparece na ficha do evento. A dica ou link é opcional. Ativo faz o grupo aparecer nos formulários.',
        },
        {
            selector: '[data-tour="wa-groups-list"]',
            title: 'Lista',
            description: 'Editar preenche o formulário. Desativar esconde o grupo sem apagar. Remover pede confirmação e tira o vínculo com os eventos.',
        },
        {
            selector: '[data-tour="wa-groups-empty"]',
            title: 'Nenhum grupo',
            description: 'Quando a regional ainda não tem grupo, o vazio pede o primeiro cadastro no formulário acima.',
        },
        {
            title: 'Pronto',
            description: 'No evento, aba Avisos, marque os grupos que recebem o texto. Sem grupo ativo, o aviso fica sem destino.',
        },
    ]),
    'users-access': {
        available: () => Boolean(
            document.querySelector('[data-tour="users-page"]')
            || document.querySelector('[data-tour="user-form"]'),
        ),
        steps: () => resolve(usersAccessSteps()),
    },
};

function usersAccessSteps() {
    if (document.querySelector('[data-tour="user-form"]')) {
        const scopedPanel = document.querySelector('[data-tour="users-scoped"]');

        return [
            {
                title: 'Ficha do usuário',
                description: 'Esta ficha define quem opera o painel. O tutorial não grava, não envia link de senha e não personifica.',
            },
            {
                selector: '[data-tour="user-name"]',
                title: 'Nome',
                description: 'O nome identifica a pessoa na lista e na auditoria. Os outros dados da ficha seguem o mesmo Guardar, que este tutorial não clica.',
            },
            {
                ...(scopedPanel ? { selector: '[data-tour="users-scoped"]' } : {}),
                title: 'Acessos escopados',
                description: scopedPanel
                    ? 'Cada atribuição tem papel, regional, administração opcional e tipos de evento. Tipos vazios valem todos no âmbito. Não dê acesso de outra regional sem intenção.'
                    : 'Depois de gravar, a ficha mostra os acessos escopados. Cada atribuição tem papel, regional, administração opcional e tipos de evento. Tipos vazios valem todos no âmbito. Não dê acesso de outra regional sem intenção.',
            },
            {
                title: 'Pronto',
                description: 'Papéis do sistema dizem o que a pessoa faz. O contexto ativo diz onde ela está vendo. Nada foi alterado.',
            },
        ];
    }

    return [
        {
            title: 'Usuários',
            description: 'Quem opera o painel no seu âmbito. Cargo da igreja é outro cadastro. O tutorial não envia senha, não personifica e não muda acesso.',
        },
        {
            selector: '[data-tour="users-search"]',
            title: 'Busca',
            description: 'Nome ou e-mail. O filtro de senha aponta quem precisa trocar. A senha em si nunca é mostrada.',
        },
        {
            selector: '[data-tour="users-list"]',
            title: 'Ações da linha',
            description: 'Editar abre a ficha. Enviar link de senha, quando aparece, pede confirmação. Personificar só aparece com permissão de suporte, pede motivo com pelo menos 10 caracteres e troca a sessão.',
        },
        {
            selector: '[data-tour="users-list"]',
            title: 'Acessos escopados',
            description: 'Editar abre a ficha. Lá, cada atribuição tem papel, regional, administração opcional e tipos de evento. Tipos vazios valem todos no âmbito. Não dê acesso de outra regional sem intenção.',
        },
        {
            title: 'Pronto',
            description: 'Papéis do sistema dizem o que a pessoa faz. O contexto ativo diz onde ela está vendo.',
        },
    ];
}

let active = null;

function tourAllowed(id) {
    if (id === 'panel') {
        return true;
    }

    const raw = document.querySelector('[data-nexus-tours]')?.getAttribute('data-nexus-tours');
    if (!raw) {
        return false;
    }

    try {
        const ids = JSON.parse(raw);

        return Array.isArray(ids) && ids.includes(id);
    } catch {
        return false;
    }
}

export function startTour(id = 'panel') {
    const tour = TOURS[id];
    if (!tour || active || !tourAllowed(id) || !tour.available()) {
        return false;
    }

    const store = window.Alpine?.store('nexus');
    const peekedRail = id === 'panel' && Boolean(store && isDesktop() && store.sidebarDensity === 'icons');
    if (peekedRail) {
        store.armSidebarPeek();
    }

    const filler = createFiller();
    const reduceMotion = prefersReducedMotion();
    let reachedLast = false;
    const steps = tour.steps(filler);

    active = driver({
        ...(tour.guided ? guidedNavigation(steps, tour) : {}),
        steps: steps.map(tour.guided ? toGuidedStep : toStep),
        showProgress: true,
        progressText: '{{current}} de {{total}}',
        nextBtnText: 'Próximo',
        prevBtnText: 'Voltar',
        doneBtnText: 'Concluir',
        closeBtnLabel: 'Fechar tour',
        popoverClass: 'nexus-tour',
        overlayOpacity: 0.6,
        stagePadding: 6,
        stageRadius: 12,
        smoothScroll: !reduceMotion,
        animate: !reduceMotion,
        allowClose: true,
        onHighlightStarted: () => {
            reachedLast = reachedLast || Boolean(active?.isLastStep());
        },
        onDestroyed: () => {
            reachedLast = reachedLast || Boolean(active?.isLastStep());
            active = null;
            if (peekedRail) {
                store.sidebarPeek = false;
            }
            tour.onEnd?.(filler);
            window.Livewire?.dispatch('nexus-tour-finished', {
                outcome: reachedLast ? 'completed' : 'skipped',
                tour: id,
            });
        },
    });

    Promise.resolve(tour.prepare?.())
        .catch(() => {})
        .then(() => active?.drive());

    return true;
}

window.nexusStartTour = startTour;
