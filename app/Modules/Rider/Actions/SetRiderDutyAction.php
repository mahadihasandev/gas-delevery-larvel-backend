<?php

namespace App\Modules\Rider\Actions;

use App\Models\User;

class SetRiderDutyAction
{
    public function execute(User $rider, bool $onDuty): User
    {
        if ($rider->is_on_duty === $onDuty) {
            return $rider; // idempotent
        }

        $rider->update([
            'is_on_duty' => $onDuty,
            'duty_started_at' => $onDuty ? now() : null,
        ]);

        return $rider;
    }
}
