<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BomRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'versi' => ['sometimes', 'string', 'max:50'],
            'is_active' => ['sometimes', 'boolean'],
            'catatan' => ['nullable', 'string', 'max:1000'],
            'detail' => ['required', 'array', 'min:1'],
            'detail.*.id_bahan' => ['required', 'integer', 'distinct', 'exists:bahan_baku,id_bahan'],
            'detail.*.jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'detail.*.catatan' => ['nullable', 'string', 'max:500'],
        ];
    }
}
