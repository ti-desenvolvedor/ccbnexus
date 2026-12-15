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
        description: 'Regionais, administrações, casas de oração, usuários e papéis.',
    },
    {
        selector: '[data-sidebar-section="ops"] > .sidebar-root',
        title: 'Operação',
        description: 'Locais, salas, reservas e estacionamentos.',
    },
    {
        selector: '[data-sidebar-section="agenda"] > .sidebar-root',
        title: 'Agenda',
        description: 'Eventos, importação por planilha, catálogo público, aprovações e mensagens.',
    },
    {
        selector: '[data-sidebar-section="secretaria"] > .sidebar-root',
        title: 'Secretaria',
        description: 'Lista de Batismos e Diversos, Relatório de Marcações, avisos do boletim e grupos de WhatsApp.',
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
        description: 'Regional, administração e casa em que você está trabalhando. Listas e cadastros seguem esta escolha, então confira antes de gravar.',
    },
    {
        selector: '[data-tour="shortcuts"]',
        title: 'Páginas fixadas',
        description: 'Fixe as telas que você usa sempre para abrir com um clique.',
    },
    {
        selector: '[data-tour="help"]',
        title: 'Ajuda e tutoriais',
        description: 'Reveja este tour, as boas-vindas e as demonstrações passo a passo, como a de cadastrar um evento.',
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

const TOURS = {
    panel: {
        available: () => true,
        steps: () => [
            ...panelSidebarSteps(),
            ...resolve(TOPBAR_STEPS),
            {
                title: 'Tudo pronto',
                description: 'Comece pelo contexto ativo e use a busca quando não souber onde algo fica.',
            },
        ],
    },
    'event-create': {
        available: () => Boolean(document.querySelector('[data-tour="event-title"]')),
        steps: (filler) => resolve([
            {
                title: 'Cadastrar um evento',
                description: 'Vamos montar um evento de exemplo no formulário real. Nada é salvo, e ao fechar a demonstração os campos de exemplo são apagados.',
            },
            {
                selector: '[data-tour="event-title"]',
                title: 'Título',
                description: 'Use um nome que a secretaria e os irmãos reconheçam na agenda e no boletim.',
                onHighlighted: () => filler.type('event-title', EXAMPLE_TITLE),
            },
            {
                selector: '[data-tour="event-regional"]',
                title: 'Regional',
                description: 'Vem do contexto ativo. O evento pertence a esta regional e só aparece para quem tem acesso a ela.',
            },
            {
                selector: '[data-tour="event-type"]',
                title: 'Tipo do evento',
                description: 'Santa Ceia, Batismo, Reunião e outros. O tipo define as regras: se precisa de aprovação, se pode ter administração dona e o modelo de aviso.',
            },
            {
                selector: '[data-tour="event-format"]',
                title: 'Formato',
                description: 'Presencial, somente online ou híbrido.',
            },
            {
                selector: '[data-tour="event-starts"]',
                title: 'Início',
                description: 'Preenchemos o próximo sábado às 19h30 como exemplo.',
                onHighlighted: () => filler.set('event-starts', nextSaturday(19, 30)),
            },
            {
                selector: '[data-tour="event-ends"]',
                title: 'Fim',
                description: 'Precisa ser depois do início. É com este intervalo que o sistema verifica conflito de sala.',
                onHighlighted: () => filler.set('event-ends', nextSaturday(21, 0)),
            },
            {
                selector: '[data-tour="event-tabs"]',
                title: 'As outras partes',
                description: 'Local (casa e sala, com verificação de conflito), Público (cargos convidados), Recorrência, Estrutura (som, refeições, Libras) e Avisos (boletim e WhatsApp). Se uma aba tiver erro, ela mostra quantos.',
            },
            {
                selector: '[data-tour="event-actions"]',
                title: 'Salvar ou enviar',
                description: 'Salvar rascunho guarda sem publicar. Publicar, ou Enviar para aprovação quando você não aprova eventos, manda o evento para a agenda ou para a fila do Facilitador.',
                side: 'top',
            },
            {
                title: 'Pronto para o seu',
                description: 'Ao concluir, o exemplo sai do formulário. Preencha com os dados reais e salve. Esta demonstração fica em Ajuda, no topo, para quando precisar.',
            },
        ]),
        onEnd: (filler) => filler.restore(),
    },
};

let active = null;

export function startTour(id = 'panel') {
    const tour = TOURS[id];
    if (!tour || active?.isActive() || !tour.available()) {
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

    active = driver({
        steps: tour.steps(filler).map(toStep),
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

    active.drive();

    return true;
}

window.nexusStartTour = startTour;
