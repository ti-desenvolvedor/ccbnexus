<?php

namespace App\Services\Messaging;

use App\Models\SystemMessage;
use App\Models\SystemMessageRecipient;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class SystemMessageService
{
    /**
     * @param  list<int|User>|Collection<int, User|int>  $recipients
     * @param  array{kind?: string, subject: string, body: string, regional_id?: int|null, created_by?: int|null, source?: Model|null, meta?: array|null, email_status?: string, whatsapp_status?: string}  $data
     */
    public function publish(array $data, iterable $recipients): SystemMessage
    {
        $kind = $data['kind'] ?? SystemMessage::KIND_MESSAGE;
        if (! in_array($kind, [SystemMessage::KIND_MESSAGE, SystemMessage::KIND_ALERT, SystemMessage::KIND_NOTICE], true)) {
            throw new InvalidArgumentException('Tipo de mensagem inválido.');
        }

        $subject = trim((string) ($data['subject'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));
        if ($subject === '' || $body === '') {
            throw new InvalidArgumentException('Assunto e corpo são obrigatórios.');
        }

        $userIds = $this->normalizeRecipientIds($recipients);
        if ($userIds === []) {
            throw new InvalidArgumentException('É necessário pelo menos um destinatário.');
        }

        return DB::transaction(function () use ($data, $kind, $subject, $body, $userIds) {
            $source = $data['source'] ?? null;

            $message = SystemMessage::query()->create([
                'kind' => $kind,
                'subject' => $subject,
                'body' => $body,
                'regional_id' => $data['regional_id'] ?? null,
                'created_by' => $data['created_by'] ?? null,
                'source_type' => $source instanceof Model ? $source->getMorphClass() : null,
                'source_id' => $source instanceof Model ? $source->getKey() : null,
                'meta' => $data['meta'] ?? null,
            ]);

            $emailStatus = $data['email_status'] ?? SystemMessageRecipient::STATUS_NONE;
            $whatsappStatus = $data['whatsapp_status'] ?? SystemMessageRecipient::STATUS_NONE;
            $now = now();

            $rows = [];
            foreach ($userIds as $userId) {
                $rows[] = [
                    'system_message_id' => $message->id,
                    'user_id' => $userId,
                    'read_at' => null,
                    'email_status' => $emailStatus,
                    'whatsapp_status' => $whatsappStatus,
                    'delivery_meta' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            SystemMessageRecipient::query()->insert($rows);

            activity()
                ->causedBy(isset($data['created_by']) ? User::query()->find($data['created_by']) : null)
                ->performedOn($message)
                ->event('system_message_published')
                ->withProperties([
                    'kind' => $kind,
                    'recipients' => count($userIds),
                    'regional_id' => $message->regional_id,
                ])
                ->log('Mensagem de sistema publicada');

            return $message->fresh(['recipients']);
        });
    }

    public function markRead(SystemMessageRecipient $recipient, User $user): void
    {
        if ((int) $recipient->user_id !== (int) $user->id && ! $user->isSuperAdmin()) {
            throw new InvalidArgumentException('Não pode marcar esta mensagem como lida.');
        }

        if ($recipient->read_at !== null) {
            return;
        }

        $recipient->forceFill(['read_at' => now()])->save();
    }

    public function markAllReadFor(User $user): int
    {
        return SystemMessageRecipient::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now(), 'updated_at' => now()]);
    }

    public function unreadCountFor(User $user): int
    {
        return SystemMessageRecipient::query()
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    /**
     * @param  list<int|User>|Collection<int, User|int>  $recipients
     * @return list<int>
     */
    private function normalizeRecipientIds(iterable $recipients): array
    {
        $ids = [];
        foreach ($recipients as $recipient) {
            if ($recipient instanceof User) {
                $ids[] = (int) $recipient->id;
            } elseif (is_numeric($recipient)) {
                $ids[] = (int) $recipient;
            }
        }

        return array_values(array_unique(array_filter($ids)));
    }
}
