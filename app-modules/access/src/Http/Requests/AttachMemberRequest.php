<?php

declare(strict_types=1);

namespace Modules\Access\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AttachMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'min:1'],
        ];
    }
}
