<?php

namespace Modules\HelpDesk\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null
            && $this->user()->can('abrir chamado');
    }

    public function rules(): array
    {
        return [
            'ticket_title' => ['required', 'string', 'max:191'],
            'ticket_description' => ['required', 'string'],
            'category_id' => ['required', 'integer', 'exists:ticket_categories,id'],
            'subcategory_id' => [
                'required',
                'integer',
                Rule::exists('ticket_sub_categories', 'id')
                    ->where('ticket_category_id', $this->input('category_id')),
            ],
            'ticket_files' => ['nullable', 'array'],
            'ticket_files.*' => ['file', 'max:4096'],
        ];
    }
}
