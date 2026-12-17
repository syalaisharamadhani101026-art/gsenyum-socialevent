<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class DashboardRequest extends AccountingReportRequest
{
    protected function prepareForValidation(): void
    {
        $period = $this->input('period', $this->filled('from') || $this->filled('to') ? 'custom' : 'this_month');
        $this->merge(['period' => $period]);
        if (in_array($period, ['this_month', 'last_month'], true)) {
            $month = now('Asia/Jakarta')->startOfMonth();
            if ($period === 'last_month') {
                $month->subMonth();
            }
            $this->merge(['from' => $month->format('Y-m-d'), 'to' => $month->endOfMonth()->format('Y-m-d')]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $rules = parent::rules();

        return ['period' => ['required', Rule::in(['this_month', 'last_month', 'custom'])],
            'from' => ['required', ...$rules['from']], 'to' => ['required', ...$rules['to']],
            'schedule_id' => $rules['schedule_id'], 'page' => $rules['page']];
    }

    public function messages(): array
    {
        return [...parent::messages(), 'required' => ':attribute wajib diisi.', 'period.in' => 'Pilih periode dashboard yang tersedia.'];
    }

    public function attributes(): array
    {
        return [...parent::attributes(), 'period' => 'Periode'];
    }
}
