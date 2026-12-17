<?php

namespace App\Http\Requests;

use App\Support\ReserveSeats;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('buyer_email'))) {
            $this->merge(['buyer_email' => mb_strtolower(trim($this->input('buyer_email')))]);
        }
        if (is_string($this->input('buyer_whatsapp'))) {
            $this->merge(['buyer_whatsapp' => preg_replace('/[\\s().-]/', '', $this->input('buyer_whatsapp'))]);
        }
    }

    public function rules(): array
    {
        return ['form_token' => ['required', 'uuid'], ...ReserveSeats::rules()];
    }

    public function messages(): array
    {
        return ReserveSeats::messages();
    }

    public function attributes(): array
    {
        return ReserveSeats::attributes();
    }

    public function after(): array
    {
        return [ReserveSeats::checkNames(...)];
    }

    protected function failedValidation(Validator $validator): void
    {
        $token = $this->input('form_token');
        if (is_string($token) && Str::isUuid($token) && $this->session()->has('reservation_forms.'.$token)) {
            $this->session()->put('reservation_forms.'.$token.'.alerts', $validator->errors()->all());
        }
        parent::failedValidation($validator);
    }
}
