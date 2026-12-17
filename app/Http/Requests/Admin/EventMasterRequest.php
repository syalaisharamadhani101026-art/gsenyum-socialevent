<?php

namespace App\Http\Requests\Admin;

use App\Support\RupiahInput;
use Illuminate\Foundation\Http\FormRequest;

class EventMasterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->is_admin;
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'event_category_id' => ['required', 'integer', 'exists:event_categories,id'],
            'description' => ['required', 'string', 'max:20000'],
            'image' => ['prohibited'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'costs' => ['sometimes', 'array', 'max:50'],
            'costs.*' => ['required', 'array:name,amount'],
            'costs.*.name' => ['required', 'string', 'max:150'],
            'costs.*.amount' => ['required', 'integer', 'min:0', 'max:999999999999'],
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('costs')) {
            $this->merge(['costs' => RupiahInput::costs($this->input('costs'))]);
        }
    }

    public function attributes(): array
    {
        return ['title' => 'Judul', 'event_category_id' => 'Kategori', 'description' => 'Deskripsi', 'image' => 'Gambar acara', 'photo' => 'Foto acara',
            'costs' => 'Daftar biaya', 'costs.*.name' => 'Nama biaya', 'costs.*.amount' => 'Nominal estimasi'];
    }

    public function messages(): array
    {
        return ['required' => ':attribute wajib diisi.', 'string' => ':attribute harus berupa teks.',
            'integer' => ':attribute harus berupa bilangan bulat rupiah.', 'min' => ':attribute minimal :min.',
            'max' => ':attribute melewati batas :max.', 'array' => ':attribute tidak valid.',
            'image.prohibited' => 'Gunakan Upload foto acara untuk mengganti gambar.', 'exists' => 'Kategori tidak tersedia.',
            'photo.image' => 'Foto harus berupa gambar JPG, PNG, atau WebP.', 'photo.mimes' => 'Foto harus berjenis JPG, PNG, atau WebP.',
            'photo.max' => 'Ukuran foto maksimal 4 MB.'];
    }
}
