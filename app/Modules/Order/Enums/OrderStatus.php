<?php

namespace App\Modules\Order\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Assigned = 'assigned';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'অপেক্ষমাণ (Pending)',
            self::Assigned => 'নির্ধারিত (Assigned)',
            self::OutForDelivery => 'পথে আছে (On Way)',
            self::Delivered => 'পৌঁছে গেছে (Delivered)',
            self::Cancelled => 'বাতিল (Cancelled)',
        };
    }

    /** Tailwind colour family used by dashboard badges. */
    public function color(): string
    {
        return match ($this) {
            self::Pending => 'amber',
            self::Assigned => 'sky',
            self::OutForDelivery => 'violet',
            self::Delivered => 'emerald',
            self::Cancelled => 'rose',
        };
    }

    /** @return list<self> */
    public static function active(): array
    {
        return [self::Pending, self::Assigned, self::OutForDelivery];
    }

    public function isFinal(): bool
    {
        return $this === self::Delivered || $this === self::Cancelled;
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, match ($this) {
            self::Pending => [self::Assigned, self::Cancelled],
            self::Assigned => [self::Assigned, self::OutForDelivery, self::Pending, self::Cancelled],
            self::OutForDelivery => [self::Delivered, self::Cancelled],
            self::Delivered, self::Cancelled => [],
        }, true);
    }
}
