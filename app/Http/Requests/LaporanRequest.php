<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LaporanRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'mulai' => ['required', 'date'],
            'sampai' => ['required', 'date', 'after_or_equal:mulai'],
            'metode' => ['nullable', Rule::in(['tunai', 'transfer_bank', 'qris'])],
        ];
    }
}
