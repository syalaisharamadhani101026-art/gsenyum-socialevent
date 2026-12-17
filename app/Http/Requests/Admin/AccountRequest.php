<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9]+(?:[-.][A-Z0-9]+)*$/D', Rule::unique(Account::class, 'code')->ignore($this->route('account'))],
            'name' => ['required', 'string', 'max:150'],
            'group' => ['required', Rule::in(array_keys(Account::GROUPS))],
            'is_active' => ['required', 'boolean'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('code'))) {
            $this->merge(['code' => mb_strtoupper(trim($this->input('code')))]);
        }
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'unique' => 'Kode akun sudah digunakan.',
            'regex' => 'Kode akun hanya boleh berisi huruf, angka, titik, atau tanda hubung di antara bagian kode.',
            'max' => ':attribute melewati batas :max karakter.', 'string' => ':attribute harus berupa teks.',
            'in' => 'Kelompok akun tidak tersedia.', 'boolean' => 'Status aktif tidak valid.'];
    }

    public function attributes(): array
    {
        return ['code' => 'Kode akun', 'name' => 'Nama akun', 'group' => 'Kelompok akun', 'is_active' => 'Status aktif'];
    }
}
