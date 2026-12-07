<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PembelianRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_bahan' => ['required', 'integer', 'exists:bahan_baku,id_bahan'],
            'items.*.kuantitas' => ['required', 'numeric', 'gt:0'],
            'items.*.harga_satuan' => ['required', 'numeric', 'min:0'],
            'pemasok' => ['nullable', 'string', 'max:255'],
            'nomor_referensi' => ['nullable', 'string', 'max:100'],
            'tanggal' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
