<?php

namespace App\Http\Requests\Admin;

use App\Support\ExpensePosting;
use App\Support\RupiahInput;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class EventExpenseRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('amount')) {
            $this->merge(['amount' => RupiahInput::normalize($this->input('amount'))]);
        }
    }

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
        return ExpensePosting::rules();
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'integer' => ':attribute harus berupa rupiah atau bilangan bulat.',
            'string' => ':attribute harus berupa teks.', 'max' => ':attribute melewati batas :max.',
            'min' => ':attribute minimal :min.', 'exists' => ':attribute tidak tersedia.',
            'date_format' => 'Tanggal pembayaran harus berformat tahun-bulan-tanggal.',
            'after_or_equal' => 'Tanggal pembayaran minimal 1 Januari 1900.',
            'before_or_equal' => 'Tanggal pembayaran aktual tidak boleh melewati hari ini.'];
    }

    public function attributes(): array
    {
        return ['event_schedule_id' => 'Jadwal acara', 'event_schedule_cost_id' => 'Baris estimasi', 'description' => 'Keterangan',
            'paid_on' => 'Tanggal pembayaran', 'amount' => 'Nominal aktual', 'expense_account_id' => 'Akun beban', 'funding_account_id' => 'Sumber dana'];
    }
}
