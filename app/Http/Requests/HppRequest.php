<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class HppRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_produk' => ['required', 'integer', 'exists:produk,id_produk'],
            'jumlah_hasil' => ['required', 'numeric', 'gt:0'],
            'tanggal' => ['nullable', 'date'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'kurangi_stok' => ['sometimes', 'boolean'],
            'alokasi' => ['sometimes', 'array'],
            'alokasi.*.id_tenaga_kerja' => ['nullable', 'integer', 'exists:biaya_tenaga_kerja,id_tenaga_kerja'],
            'alokasi.*.id_overhead' => ['nullable', 'integer', 'exists:biaya_overhead,id_overhead'],
            'alokasi.*.nilai' => ['nullable', 'numeric', 'min:0'],
            'alokasi.*.dasar' => ['nullable', 'string', 'max:255'],
            'alokasi.*.catatan' => ['nullable', 'string', 'max:500'],
        ];
    }
}
