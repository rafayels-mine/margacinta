<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BahanBakuRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_bahan' => ['required', 'string', 'max:255'],
            'satuan' => ['required', 'string', 'max:50'],
            'harga_beli' => ['required', 'numeric', 'min:0', 'max:9999999999999'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
