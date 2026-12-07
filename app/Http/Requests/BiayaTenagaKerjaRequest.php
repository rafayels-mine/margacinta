<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BiayaTenagaKerjaRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', 'string', 'max:255'],
            'biaya' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'satuan_waktu' => ['required', Rule::in(['jam', 'hari', 'bulan'])],
            'dasar_pembagian' => ['nullable', 'string', 'max:255'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
