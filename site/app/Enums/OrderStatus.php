<?php

namespace App\Enums;

/**
 * Baianati Platform's order statuses: Pending → Confirmed → Processing → Ready → On the way → Completed, or Cancelled.
 */
enum OrderStatus: string
{
    case Pending = 'pending';
    case Confirmed = 'confirmed';
    case Processing = 'processing';
    case Ready = 'ready';
    case OnTheWay = 'on_the_way';
    case Completed = 'completed';
    case Cancelled = 'cancelled';

    public function label(?string $locale = null): string
    {
        return __('orders.status.'.$this->value, [], $locale);
    }

    /**
     * Still on the shop's live board.
     */
    public function isOpen(): bool
    {
        return ! in_array($this, [self::Completed, self::Cancelled], true);
    }

    /**
     * The next step for an order of this channel; "On the way" is for delivery only.
     */
    public function next(OrderChannel $channel): ?self
    {
        return match ($this) {
            self::Pending => self::Confirmed,
            self::Confirmed => self::Processing,
            self::Processing => self::Ready,
            self::Ready => $channel === OrderChannel::Delivery ? self::OnTheWay : self::Completed,
            self::OnTheWay => self::Completed,
            self::Completed, self::Cancelled => null,
        };
    }

    public function canMoveTo(self $to, OrderChannel $channel): bool
    {
        if ($to === self::Cancelled) {
            return $this->isOpen();
        }

        return $this->next($channel) === $to;
    }

    /**
     * The steps a customer sees while following an order of this channel.
     *
     * @return list<self>
     */
    public static function track(OrderChannel $channel): array
    {
        return array_values(array_filter(
            [self::Pending, self::Confirmed, self::Processing, self::Ready, self::OnTheWay, self::Completed],
            fn (self $status): bool => $status !== self::OnTheWay || $channel === OrderChannel::Delivery,
        ));
    }
}
