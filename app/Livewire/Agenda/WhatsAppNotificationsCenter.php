<?php

namespace App\Livewire\Agenda;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\Event;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\OrganizationalContextService;
use App\Services\WhatsAppNoticeQueueCriteria;
use App\Services\WhatsAppNoticeQueueQuery;
use App\Services\WhatsAppNoticeService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use InvalidArgumentException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class WhatsAppNotificationsCenter extends Component
{
    use AuthorizesRequests;
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'ocultar_passados', except: true)]
    public bool $hidePast = true;

    #[Url(as: 'envio', except: WhatsAppNoticeQueueCriteria::SEND_ALL)]
    public string $sendFilter = WhatsAppNoticeQueueCriteria::SEND_ALL;

    #[Locked]
    public ?int $selected_event_id = null;

    public ?int $selected_template_id = null;

    public bool $show_editor = false;

    public string $body_final = '';

    #[Locked]
    public ?int $active_notice_id = null;

    /** @var array<int, string> */
    public array $flash_copies = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingHidePast(): void
    {
        $this->resetPage();
    }

    public function updatingSendFilter(): void
    {
        $this->resetPage();
    }

    public function mount(): void
    {
        $this->authorize('viewAny', WhatsAppNotice::class);
        if (! in_array($this->sendFilter, [
            WhatsAppNoticeQueueCriteria::SEND_ALL,
            WhatsAppNoticeQueueCriteria::SEND_PENDING,
            WhatsAppNoticeQueueCriteria::SEND_SENT,
        ], true)) {
            $this->sendFilter = WhatsAppNoticeQueueCriteria::SEND_ALL;
        }
    }

    public function openEditor(int $eventId): void
    {
        $event = Event::query()->with(['whatsappNoticeTemplate', 'location', 'eventType'])->findOrFail($eventId);
        $this->authorize('update', $event);
        $this->assertActiveRegional($event);

        if (! $event->whatsapp_enabled) {
            $this->addError('selected_event_id', __('WhatsApp não está ativo neste evento.'));

            return;
        }

        $this->selected_event_id = $event->id;
        $this->selected_template_id = $event->whatsapp_notice_template_id;
        $this->active_notice_id = null;
        $this->body_final = '';
        $this->show_editor = true;
    }

    public function generate(WhatsAppNoticeService $service): void
    {
        $eventId = (int) ($this->selected_event_id ?? 0);
        $tplId = (int) ($this->selected_template_id ?? 0);
        if (! $eventId || ! $tplId) {
            $this->addError('selected_template_id', __('Selecione um template.'));

            return;
        }

        $event = Event::query()->with(['location', 'eventType'])->findOrFail($eventId);
        $this->authorize('update', $event);
        $this->assertActiveRegional($event);

        $template = WhatsAppNoticeTemplate::query()->where('is_active', true)->findOrFail($tplId);
        $this->authorize('createFromEvent', [WhatsAppNotice::class, $event]);

        try {
            $notice = $service->createDraftFromEvent($event, $template, auth()->user(), [
                'signature' => $event->regional?->name
                    ? ("*A Administração*\n*{$event->regional->name}*")
                    : '',
            ]);
        } catch (InvalidArgumentException $e) {
            $this->addError('selected_template_id', $e->getMessage());

            return;
        }

        $this->active_notice_id = $notice->id;
        $this->body_final = $notice->body_final;
    }

    public function saveDraft(WhatsAppNoticeService $service): void
    {
        if (! $this->active_notice_id) {
            return;
        }
        $notice = WhatsAppNotice::query()->findOrFail($this->active_notice_id);
        $this->authorize('update', $notice);
        $this->assertActiveRegionalForNotice($notice);

        try {
            $updated = $service->updateDraftText($notice, $this->body_final);
        } catch (InvalidArgumentException $e) {
            $this->addError('body_final', $e->getMessage());

            return;
        }

        $this->body_final = $updated->body_final;
        session()->flash('status', __('Rascunho atualizado.'));
    }

    public function markSent(WhatsAppNoticeService $service): void
    {
        if (! $this->active_notice_id) {
            return;
        }
        $notice = WhatsAppNotice::query()->findOrFail($this->active_notice_id);
        $this->authorize('markSent', $notice);
        $this->assertActiveRegionalForNotice($notice);

        try {
            $service->markSentManual($notice, auth()->user());
        } catch (InvalidArgumentException $e) {
            $this->addError('active_notice_id', $e->getMessage());

            return;
        }

        session()->flash('status', __('Marcado como enviado (manual).'));
    }

    public function getWaLinkProperty(): ?string
    {
        $body = trim(str_replace("\u{FFFD}", '', $this->body_final));
        if ($body === '') {
            return null;
        }

        // Nunca wa.me: o redirect do encurtador corrompe emoji UTF-8 de 4 bytes.
        $encoded = rawurlencode($body);
        if (strlen($encoded) > 4000) {
            return 'https://api.whatsapp.com/send/';
        }

        return 'https://api.whatsapp.com/send/?text='.$encoded;
    }

    public function render(
        OrganizationalContextService $context,
        WhatsAppNoticeQueueQuery $queue,
        WhatsAppNoticeService $service,
    ) {
        $this->authorize('viewAny', WhatsAppNotice::class);

        $user = auth()->user();
        $rid = $context->activeRegionalId();

        $events = $queue->paginate(
            $user,
            $rid,
            new WhatsAppNoticeQueueCriteria(
                search: $this->search,
                hidePast: $this->hidePast,
                sendStatus: $this->sendFilter,
            ),
            $this->paginatePerPage(),
        );

        $templates = $queue->templatesFor($user, $rid);

        $history = [];
        $targetGroups = [];
        $activeNotice = null;
        $selectedEvent = null;
        if ($this->selected_event_id) {
            $selectedEvent = Event::query()->with('whatsappGroups')->find($this->selected_event_id);
            if ($selectedEvent) {
                $this->authorize('view', $selectedEvent);
                $history = $queue->historyForEvent($selectedEvent);
                $targetGroups = $service->targetGroupNames($selectedEvent);
            }
            if ($this->active_notice_id) {
                $activeNotice = WhatsAppNotice::query()->with('sender')->find($this->active_notice_id);
                if ($activeNotice) {
                    $this->authorize('view', $activeNotice);
                }
            }
        }

        return view('livewire.agenda.whatsapp-notifications-center', [
            'events' => $events,
            'templates' => $templates,
            'history' => $history,
            'targetGroups' => $targetGroups,
            'activeNotice' => $activeNotice,
            'selectedEvent' => $selectedEvent,
            'activeRegionalId' => $rid,
            'noticeService' => $service,
        ]);
    }

    protected function assertActiveRegional(Event $event): void
    {
        $rid = app(OrganizationalContextService::class)->activeRegionalId();
        abort_unless($rid && (int) $event->regional_id === (int) $rid, 403);
    }

    protected function assertActiveRegionalForNotice(WhatsAppNotice $notice): void
    {
        $rid = app(OrganizationalContextService::class)->activeRegionalId();
        abort_unless($rid && (int) $notice->regional_id === (int) $rid, 403);
    }
}
