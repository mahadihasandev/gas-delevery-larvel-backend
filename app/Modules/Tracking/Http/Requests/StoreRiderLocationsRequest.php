<?php

namespace App\Modules\Tracking\Http\Requests;

use App\Core\Http\Requests\BaseFormRequest;

class StoreRiderLocationsRequest extends BaseFormRequest
{
    public function rules(): array
    {
        $max = config('gasdelivery.tracking.max_batch');

        return [
            'points' => ['required', 'array', 'min:1', "max:{$max}"],
            'points.*.lat' => ['required', 'numeric', 'between:-90,90'],
            'points.*.lng' => ['required', 'numeric', 'between:-180,180'],
            'points.*.accuracy' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'points.*.speed' => ['nullable', 'numeric', 'min:0', 'max:200'],
            'points.*.heading' => ['nullable', 'numeric', 'between:0,360'],
            'points.*.recorded_at' => ['nullable', 'date'],
        ];
    }
}
