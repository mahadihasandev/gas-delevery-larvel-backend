<?php

namespace App\Modules\Order\Http\Requests\Admin;

use App\Core\Http\Requests\BaseFormRequest;
use App\Modules\Auth\Enums\UserRole;
use Illuminate\Validation\Rule;

class AssignRiderRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'rider_id' => [
                'required', 'integer',
                Rule::exists('users', 'id')->where('role', UserRole::Rider->value)->where('is_active', true),
            ],
        ];
    }
}
