<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OsdrFilterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
            'q'     => ['nullable', 'string', 'max:100'],
            'sort'  => ['nullable', Rule::in(['dataset_id', 'title', 'updated_at', 'inserted_at'])],
            'dir'   => ['nullable', Rule::in(['asc', 'desc'])],
        ];
    }
}

