<?php

namespace App\Core\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shared FormRequest base providing consistent authorization default
 * and input trimming/normalization hooks for all feature requests.
 */
abstract class BaseFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $sanitized = [];

        foreach ($this->all() as $key => $value) {
            $sanitized[$key] = is_string($value) ? trim($value) : $value;
        }

        if ($sanitized !== []) {
            $this->merge($sanitized);
        }
    }
}
