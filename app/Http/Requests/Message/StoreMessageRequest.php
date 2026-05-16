<?php

namespace App\Http\Requests\Message;

use Illuminate\Foundation\Http\FormRequest;


class StoreMessageRequest extends FormRequest
{

public function authorize(): bool
{
    $chat = $this->route('chat');

    if (is_numeric($chat)) {
        $chat = \App\Models\Chat::find($chat);
    }

    return $chat && $this->user()->id === $chat->user_id;
}


    public function rules(): array
    {
        return [
            'content' => [
                'required',
                'string',
                'min:15',         
                'max:5000',        
                'not_regex:/<script.*?>.*?<\/script>/si',
            ],
        ];
    }


    public function messages(): array
    {
        return [
            'content.required' => 'يجب إدخال نص الخبر',
            'content.string' => 'المحتوى يجب أن يكون نصاً',
            'content.min' => 'الخبر قصير جداً، يرجى إدخال خبر أطول (15 حرف على الأقل)',
            'content.max' => 'الخبر طويل جداً، الحد الأقصى 5000 حرف',
            'content.not_regex' => 'المحتوى يحتوي على رموز ممنوعة',
        ];
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('content')) {
            $content = $this->content;
            
            $jsonCheck = json_decode($content, true);
            if (is_array($jsonCheck) && isset($jsonCheck['content'])) {
                $content = $jsonCheck['content'];
            }
            
            $content = preg_replace('/\s+/', ' ', trim($content));
            
            $content = preg_replace('/[\x{200B}-\x{200D}\x{FEFF}]/u', '', $content);
            
            $this->merge([
                'content' => $content,
            ]);
        }
    }


    public function validatedData(): array
    {
        return array_merge($this->validated(), [
            'type' => 'user',
            'analysis_status' => 'pending',
        ]);
    }
}