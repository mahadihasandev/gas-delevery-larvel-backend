<?php

namespace App\Modules\Order\Enums;

enum OrderPaymentStatus: string
{
    case Unpaid = 'unpaid';
    case PendingVerification = 'pending_verification';
    case Paid = 'paid';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Unpaid',
            self::PendingVerification => 'Awaiting bKash check',
            self::Paid => 'Paid',
            self::Rejected => 'bKash rejected',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Unpaid => 'slate',
            self::PendingVerification => 'amber',
            self::Paid => 'emerald',
            self::Rejected => 'rose',
        };
    }
}
