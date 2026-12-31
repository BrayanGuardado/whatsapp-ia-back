<?php

namespace App\Services;

use App\Models\WhatsAppMessage;

class ConversationService
{
    private const HISTORY_LIMIT = 10;

    /**
     * Store an incoming message, or return null when it was already received.
     */
    public function registerIncomingMessage(string $phone, string $messageId, string $content): ?WhatsAppMessage
    {
        $message = WhatsAppMessage::createOrFirst(
            ['whatsapp_message_id' => $messageId],
            ['phone' => $phone, 'role' => 'user', 'content' => $content]
        );

        return $message->wasRecentlyCreated ? $message : null;
    }

    /**
     * Store a reply that was sent to the customer.
     */
    public function registerReply(string $phone, string $content): void
    {
        WhatsAppMessage::create([
            'phone' => $phone,
            'role' => 'assistant',
            'content' => $content,
        ]);
    }

    /**
     * Get the latest messages that precede the given one, oldest first.
     *
     * @return list<array{role: string, content: string}>
     */
    public function getHistoryBefore(WhatsAppMessage $message): array
    {
        return WhatsAppMessage::query()
            ->where('phone', $message->phone)
            ->where('id', '<', $message->id)
            ->where('created_at', '>=', now()->subDays(WhatsAppMessage::RETENTION_DAYS))
            ->orderByDesc('id')
            ->limit(self::HISTORY_LIMIT)
            ->get(['id', 'role', 'content'])
            ->toBase()
            ->reverse()
            ->map(fn (WhatsAppMessage $previous): array => [
                'role' => $previous->role,
                'content' => $previous->content,
            ])
            ->values()
            ->all();
    }
}
