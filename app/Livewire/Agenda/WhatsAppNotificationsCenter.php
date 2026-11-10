<?php

namespace App\Livewire\Agenda;

use App\Livewire\Concerns\UsesAccountPagination;
use App\Models\Event;
use App\Models\WhatsAppNotice;
use App\Models\WhatsAppNoticeTemplate;
use App\Services\OrganizationalContextService;
use App\Services\WhatsAppNoticeService;
use Livewire\Component;
use Livewire\WithPagination;

class WhatsAppNotificationsCenter extends Component
{
    use UsesAccountPagination;
    use WithPagination;

    protected $paginationTheme = 'tailwind';

    public string $search = '';

    public ?int $selected_event_id = null;

    public ?int $selected_template_id = null;

    public bool $show_editor = false;

    public string $body_final = '';

    public ?int $active_notice_id = null;

    /** @var array<int, string> */
    public array $flash_copies = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function openEditor(int $eventId): void
    {
        $event = Event::query()->with(['whatsappNoticeTemplate', 'location', 'eventType'])->findOrFail($eventId);
        $this->authorize('update', $event);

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

        $template = WhatsAppNoticeTemplate::query()->where('is_active', true)->findOrFail($tplId);

        $this->authorize('createFromEvent', [WhatsAppNotice::class, $event]);

        $notice = $service->createDraftFromEvent($event, $template, auth()->user(), [
            'signature' => $event->regional?->name
                ? ("*A Administração*\n*{$event->regional->name}*")
                : '',
        ]);

        $this->active_notice_id = $notice->id;
        $this->body_final = $notice->body_final;
    }

    public function saveDraft(WhatsAppNoticeService $service): void
    {
        if (! $this->active_notice_id) {
            return;
        }
        $notice = WhatsAppNotice::query()->findOrFail($this->active_notice_id);
        $this->authorize('view', $notice);

        $updated = $service->updateDraftText($notice, $this->body_final);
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

        $service->markSentManual($notice, auth()->user());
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

    public function render(OrganizationalContextService $context)
    {
        $this->authorize('viewAny', WhatsAppNotice::class);

        $user = auth()->user();

        $query = Event::query()
            ->with(['regional', 'eventType'])
            ->where('is_occurrence', false)
            ->whereNull('parent_event_id')
            ->where('whatsapp_enabled', true)
            ->orderByDesc('starts_at');

        if (! $user->isSuperAdmin()) {
            $ids = $user->accessibleRegionalIds();
            $query->whereIn('regional_id', $ids === [] ? [-1] : $ids);
        }

        $rid = $context->activeRegionalId();
        if ($rid) {
            $query->where('regional_id', $rid);
        }

        if ($this->search !== '') {
            $s = '%'.$this->search.'%';
            $query->where('title', 'like', $s);
        }

        $templatesQuery = WhatsAppNoticeTemplate::query()
            ->where('is_active', true)
            ->orderByDesc('is_default')
            ->orderBy('name');

        if (! $user->isSuperAdmin()) {
            $ids = $user->accessibleRegionalIds();
            $templatesQuery->where(function ($q) use ($ids) {
                $q->whereIn('regional_id', $ids)->orWhereNull('regional_id');
            });
        }

        if ($rid) {
            $templatesQuery->where(function ($q) use ($rid) {
                $q->where('regional_id', $rid)->orWhereNull('regional_id');
            });
        }

        $templates = $templatesQuery->get();

        $history = [];
        $targetGroups = [];
        if ($this->selected_event_id) {
            $history = WhatsAppNotice::query()
                ->where('event_id', $this->selected_event_id)
                ->orderByDesc('created_at')
                ->limit(10)
                ->get();

            $selectedEvent = Event::query()->with('whatsappGroups')->find($this->selected_event_id);
            if ($selectedEvent) {
                $targetGroups = app(WhatsAppNoticeService::class)->targetGroupNames($selectedEvent);
            }
        }

        return view('livewire.agenda.whatsapp-notifications-center', [
            'events' => $query->paginate($this->paginatePerPage()),
            'templates' => $templates,
            'history' => $history,
            'targetGroups' => $targetGroups,
        ]);
    }
}
