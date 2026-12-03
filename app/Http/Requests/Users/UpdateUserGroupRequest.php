<?php

namespace App\Http\Requests\Users;

use Illuminate\Foundation\Http\FormRequest;

class UpdateUserGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->hasAnyRole(['Super-Admin', 'admin', 'ti']);
    }

    public function rules(): array
    {
        return [
            'group' => ['required', 'integer', 'exists:user_groups,id'],
        ];
    }
}
