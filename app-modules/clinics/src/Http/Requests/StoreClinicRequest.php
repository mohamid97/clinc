<?php

declare(strict_types=1);

namespace Modules\Clinics\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreClinicRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'settings' => ['sometimes', 'nullable', 'array'],
        ];
    }
}
