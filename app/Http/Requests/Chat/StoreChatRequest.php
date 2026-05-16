<?php

namespace App\Http\Requests\Chat;

use Illuminate\Foundation\Http\FormRequest;

/**
 */
class StoreChatRequest extends FormRequest
{
    /**
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     */
    public function rules(): array
    {
        return [
            'title' => [
                'sometimes',
                'string',
                'max:200',
                'nullable',
            ],
        ];
    }

    /**
     */
    public function messages(): array
    {
        return [
            'title.string' => 'العنوان يجب أن يكون نصاً',
            'title.max' => 'العنوان يجب ألا يتجاوز 200 حرف',
        ];
    }

    /**
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('title')) {
            $this->merge([
                'title' => trim($this->title) ?: null,
            ]);
        }
    }
}