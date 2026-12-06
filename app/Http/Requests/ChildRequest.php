<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'nama_panggilan' => ['required', 'string', 'max:100'],
            'tanggal_lahir' => ['required', 'date', 'before_or_equal:today'],
            'jenis_kelamin' => ['required', 'in:L,P'],
            'alergi' => ['nullable', 'array'],
            'alergi.*' => ['string'],
            'masih_asi' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'nama_panggilan.required' => 'Nama panggilan anak wajib diisi.',
            'tanggal_lahir.required' => 'Tanggal lahir anak wajib diisi.',
            'tanggal_lahir.before_or_equal' => 'Tanggal lahir tidak boleh di masa depan.',
            'jenis_kelamin.required' => 'Pilih jenis kelamin anak (Laki-laki atau Perempuan).',
        ];
    }
}
