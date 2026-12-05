<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class MeasurementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'child_id' => ['required', 'exists:children,id'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'bb' => ['required', 'numeric', 'between:2.0,20.0'],
            'tb' => ['required', 'numeric', 'between:45.0,110.0'],
            'cara_ukur' => ['nullable', 'in:berbaring,berdiri'],
            'konfirmasi_data' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tanggal.required' => 'Tanggal pengukuran wajib diisi.',
            'tanggal.before_or_equal' => 'Tanggal pengukuran tidak boleh di masa depan.',
            'bb.required' => 'Berat badan wajib diisi.',
            'bb.between' => 'Nilai tidak wajar, silakan ukur ulang. Berat badan harus antara 2 hingga 20 kg.',
            'tb.required' => 'Tinggi / panjang badan wajib diisi.',
            'tb.between' => 'Nilai tidak wajar, silakan ukur ulang. Tinggi badan harus antara 45 hingga 110 cm.',
        ];
    }
}
