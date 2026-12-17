<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EventHelpRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'message' => ['required', 'string', 'max:'.config('event_help.max_message')],
            'context_slug' => ['nullable', 'string', 'max:255'],
            'page_context_slug' => ['nullable', 'string', 'max:255'],
            'selected_slug' => ['nullable', 'string', 'max:255'],
            'history' => ['nullable', 'array', 'max:8'],
            'history.*.role' => ['required_with:history', 'string', 'in:user,assistant'],
            'history.*.text' => ['required_with:history', 'string', 'max:300'],
        ];
    }

    public function messages(): array
    {
        return ['message.required' => 'Tulis pertanyaan atau pilih pertanyaan cepat.', 'message.max' => 'Pertanyaan maksimal :max karakter.',
            'string' => 'Isian bantuan harus berupa teks.', 'max' => 'Konteks acara tidak valid.'];
    }
}
