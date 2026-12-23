<?php

namespace App\Http\Requests;

use App\Enums\MessageType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SendMessageRequest extends FormRequest
{
    /**
     * The API key middleware already authenticates the caller.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Strip spaces, dashes, brackets and a leading "+" from the phone number.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('to'))) {
            $this->merge([
                'to' => preg_replace('/[\s\-().+]/', '', $this->input('to')),
            ]);
        }

        if (! $this->has('type')) {
            $this->merge(['type' => MessageType::Text->value]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'to' => ['required', 'string', 'regex:/^[1-9]\d{7,14}$/'],
            'type' => ['required', Rule::enum(MessageType::class)->only(MessageType::sendable())],
            'body' => ['required_if:type,text', 'prohibited_unless:type,text', 'nullable', 'string', 'max:4096'],
            'template' => ['required_if:type,template', 'prohibited_unless:type,template', 'nullable', 'array:name,language,components'],
            'template.name' => ['required_with:template', 'string', 'max:512'],
            'template.language' => ['sometimes', 'string', 'max:15'],
            'template.components' => ['sometimes', 'array'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'to.regex' => 'The to field must be a phone number in international format, e.g. 250788123456.',
        ];
    }
}
