<?php

namespace App\Http\Requests\Admin;

use App\Models\EventCategory;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class EventCategoryRequest extends FormRequest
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
        return ['name' => ['required', 'string', 'max:100', function (string $attribute, mixed $value, Closure $fail): void {
            if (! is_string($value)) {
                return;
            }
            $query = EventCategory::where('name_key', EventCategory::nameKey($value));
            if ($category = $this->route('category')) {
                $query->whereKeyNot($category->id);
            }
            if ($query->exists()) {
                $fail('Nama kategori sudah digunakan, termasuk variasi spasi dan huruf besar-kecil.');
            }
        }]];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => EventCategory::cleanName($this->input('name'))]);
        }
    }

    public function messages(): array
    {
        return ['name.required' => 'Nama kategori wajib diisi.', 'name.string' => 'Nama kategori harus berupa teks.',
            'name.max' => 'Nama kategori maksimal 100 karakter.'];
    }
}
