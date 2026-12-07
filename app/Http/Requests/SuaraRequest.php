<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SuaraRequest extends FormRequest
{
    /** Otorisasi ditangani Policy dan middleware role. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'teks' => ['required', 'string', 'max:255'],
        ];
    }
}
