<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PengeluaranRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'id_overhead' => ['required', 'integer', 'exists:biaya_overhead,id_overhead'],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'sumber' => ['required', Rule::in(['manual', 'ikon', 'suara'])],
            // BR-08: input suara wajib diperiksa dan dikonfirmasi pengguna.
            'dikonfirmasi' => ['required_if:sumber,suara', 'accepted_if:sumber,suara'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'tanggal' => ['nullable', 'date'],
        ];
    }
}
