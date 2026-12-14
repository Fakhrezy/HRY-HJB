<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Support\Phone;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($this->user()->id),
            ],
            'phone' => ['nullable', Phone::RULE],
            'address' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function messages(): array
    {
        return ['phone.regex' => 'Nomor WhatsApp tidak valid, contoh 081234567890.'];
    }

    protected function prepareForValidation(): void
    {
        if ($this->filled('phone')) {
            $this->merge(['phone' => Phone::clean($this->phone)]);
        }
    }

    /** Data siap simpan: nomor HP dalam format 62xxx. */
    public function profile(): array
    {
        $data = $this->validated();
        if (array_key_exists('phone', $data)) {
            $data['phone'] = $data['phone'] ? Phone::normalize($data['phone']) : null;
        }

        return $data;
    }
}
