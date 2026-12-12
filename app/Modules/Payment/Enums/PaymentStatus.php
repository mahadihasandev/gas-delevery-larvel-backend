<?php

namespace App\Modules\Payment\Enums;

enum PaymentStatus: string
{
    /** Cash received by the rider (counts toward his cash in hand). */
    case Collected = 'collected';
    /** bKash TrxID submitted, waiting for an admin to check it. */
    case PendingVerification = 'pending_verification';
    case Verified = 'verified';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Collected => 'সংগৃহীত (Collected)',
            self::PendingVerification => 'যাচাই বাকি (Pending)',
            self::Verified => 'যাচাইকৃত (Verified)',
            self::Rejected => 'বাতিল (Rejected)',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Collected => 'emerald',
            self::PendingVerification => 'amber',
            self::Verified => 'emerald',
            self::Rejected => 'rose',
        };
    }
}
