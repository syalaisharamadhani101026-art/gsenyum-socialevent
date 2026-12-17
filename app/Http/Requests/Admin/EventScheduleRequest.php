<?php

namespace App\Http\Requests\Admin;

use App\Support\RupiahInput;
use Illuminate\Foundation\Http\FormRequest;

class EventScheduleRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('price')) {
            $this->merge(['price' => RupiahInput::normalize($this->input('price'))]);
        }
        if ($this->has('costs')) {
            $this->merge(['costs' => RupiahInput::costs($this->input('costs'))]);
        }
    }

    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'event_master_id' => [$this->isMethod('POST') ? 'required' : 'exclude', 'integer', 'exists:event_masters,id'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:9999-12-31'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'location' => ['required', 'string', 'max:200'],
            'price' => ['required', 'integer', 'min:0', 'max:999999999999'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'costs' => ['sometimes', 'array', 'max:50'],
            'costs.*' => ['required', 'array:id,amount'],
            'costs.*.id' => ['required', 'integer', 'distinct'],
            'costs.*.amount' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    public function attributes(): array
    {
        return ['event_master_id' => 'Master acara', 'date' => 'Tanggal', 'start_time' => 'Jam mulai',
            'end_time' => 'Jam selesai', 'location' => 'Lokasi', 'price' => 'Harga per tiket', 'capacity' => 'Kuota',
            'costs' => 'Daftar estimasi', 'costs.*.id' => 'Baris estimasi', 'costs.*.amount' => 'Nominal estimasi'];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'integer' => ':attribute harus berupa bilangan bulat.',
            'string' => ':attribute harus berupa teks.', 'min' => ':attribute minimal :min.',
            'max' => ':attribute melewati batas :max.', 'exists' => ':attribute tidak tersedia.',
            'array' => ':attribute tidak valid.', 'distinct' => ':attribute tidak boleh berulang.',
            'date_format' => 'Format :attribute tidak valid.', 'after' => 'Jam selesai harus setelah jam mulai pada hari yang sama.',
            'after_or_equal' => 'Tanggal minimal 1 Januari 1900.', 'before_or_equal' => 'Tanggal melewati batas yang didukung.'];
    }
}
