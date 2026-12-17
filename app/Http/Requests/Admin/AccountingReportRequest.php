<?php

namespace App\Http\Requests\Admin;

use App\Models\Account;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AccountingReportRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (! $this->filled('from') && ! $this->filled('to')) {
            $today = now('Asia/Jakarta');
            $this->merge(['from' => $today->copy()->startOfMonth()->format('Y-m-d'),
                'to' => $today->copy()->endOfMonth()->format('Y-m-d')]);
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
        return [
            'from' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:9999-12-31'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:9999-12-31', Rule::when($this->filled('from'), ['after_or_equal:from'])],
            'schedule_id' => ['nullable', 'integer', 'exists:event_schedules,id'],
            'q' => [$this->routeIs('admin.reports.revenue', 'admin.reports.revenue.show') ? 'nullable' : 'exclude', 'string', 'max:100'],
            'account_id' => [$this->routeIs('admin.reports.ledger', 'admin.reports.expenses') ? 'nullable' : 'exclude', 'integer', 'exists:accounts,id'],
            'group' => [$this->routeIs('admin.reports.expenses') ? 'nullable' : 'exclude', Rule::in(Account::EXPENSE_GROUPS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return ['date_format' => ':attribute harus berformat tahun-bulan-tanggal.', 'after_or_equal' => ':attribute harus sama atau setelah :date.',
            'before_or_equal' => ':attribute melewati batas tanggal yang didukung.', 'integer' => ':attribute harus berupa bilangan bulat.',
            'exists' => ':attribute tidak tersedia.', 'in' => 'Pilih kelompok akun beban yang tersedia.', 'min' => ':attribute minimal :min.',
            'max' => ':attribute maksimal :max karakter.'];
    }

    public function attributes(): array
    {
        return ['from' => 'Awal periode', 'to' => 'Akhir periode', 'schedule_id' => 'Jadwal acara', 'q' => 'Pencarian', 'account_id' => 'Akun', 'group' => 'Kelompok beban', 'page' => 'Halaman'];
    }
}
