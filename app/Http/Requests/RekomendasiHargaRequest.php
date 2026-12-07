<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RekomendasiHargaRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $margin = $this->input('metode') === 'margin';
        return [
            'id_hpp' => ['required', 'integer', 'exists:hpp,id_hpp'],
            'persen' => ['required', 'numeric', 'min:0', $margin ? 'lt:100' : 'max:10000'],
            'metode' => ['required', Rule::in(['markup', 'margin'])],
        ];
    }
}
