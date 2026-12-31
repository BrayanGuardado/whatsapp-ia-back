<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;

#[Table('whatsapp_messages')]
#[Fillable(['whatsapp_message_id', 'phone', 'role', 'content'])]
class WhatsAppMessage extends Model
{
    use MassPrunable;

    /**
     * Retention period published in public/privacy-policy.html.
     */
    public const RETENTION_DAYS = 10;

    /**
     * Get the messages whose retention period has expired.
     *
     * @return Builder<static>
     */
    public function prunable(): Builder
    {
        return static::query()->where('created_at', '<', now()->subDays(self::RETENTION_DAYS));
    }
}
