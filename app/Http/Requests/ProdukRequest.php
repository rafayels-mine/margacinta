<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProdukRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_produk' => ['required', 'string', 'max:255'],
            'kategori' => ['nullable', 'string', 'max:100'],
            'gambar' => ['nullable', 'string', 'max:255'],
            'harga_jual' => ['nullable', 'numeric', 'min:0', 'max:9999999999999'],
            'stok' => ['sometimes', 'numeric', 'min:0', 'max:9999999999999'],
            'is_active' => ['sometimes', 'boolean'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
