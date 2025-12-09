<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LegacyFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'from' => ['nullable', 'date'],
            'to'   => ['nullable', 'date'],
            'q'    => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', Rule::in(['recorded_at', 'voltage', 'temp', 'source_file', 'is_nominal'])],
            'dir'  => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}

