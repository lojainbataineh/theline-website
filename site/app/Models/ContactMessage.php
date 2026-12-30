<?php

namespace App\Models;

use App\Shop\WhatsApp;
use Database\Factories\ContactMessageFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ContactMessage extends Model
{
    /** @use HasFactory<ContactMessageFactory> */
    use HasFactory;

    protected $fillable = ['first_name', 'last_name', 'phone', 'email', 'message', 'locale', 'read_at', 'replied_at', 'replied_via'];

    protected function casts(): array
    {
        return [
            'read_at' => 'datetime',
            'replied_at' => 'datetime',
        ];
    }

    /** How the shop answered: in WhatsApp or by email. The shop writes and sends there; the site sends nothing. */
    public const REPLY_WAYS = ['whatsapp', 'email'];

    public const REPLY_SUBJECT = 'رد من ذا لاين | Reply from The Line';

    /**
     * The owner's list: unread first, then the read ones still without a reply, then the replied ones last;
     * newest first in each.
     *
     * @param  Builder<ContactMessage>  $query
     */
    public function scopeInboxOrder(Builder $query): void
    {
        $query->orderByRaw('case when replied_at is not null then 2 when read_at is null then 0 else 1 end')->orderByDesc('id');
    }

    public static function unreadCount(): int
    {
        return self::query()->whereNull('read_at')->count();
    }

    public function markRead(): void
    {
        if ($this->read_at === null) {
            $this->update(['read_at' => now()]);
        }
    }

    /** The shop says it answered; a replied message is a read one too. */
    public function markReplied(string $via): void
    {
        $this->update(['replied_at' => now(), 'replied_via' => $via, 'read_at' => $this->read_at ?? now()]);
    }

    /** wa.me with the customer's number (962, no leading 0) and a short greeting with their first name. */
    public function whatsappUrl(): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $this->phone);

        if ($digits === '') {
            return null;
        }

        $greeting = __('admin.contact.reply_greeting', ['name' => $this->first_name], $this->locale === 'en' ? 'en' : 'ar');

        return WhatsApp::normalize('https://wa.me/'.$digits).'?text='.rawurlencode($greeting);
    }

    /** mailto: with the reply subject; the phone's or the computer's mail app opens it. */
    public function mailtoUrl(): ?string
    {
        return filled($this->email) ? 'mailto:'.$this->email.'?subject='.rawurlencode(self::REPLY_SUBJECT) : null;
    }
}
