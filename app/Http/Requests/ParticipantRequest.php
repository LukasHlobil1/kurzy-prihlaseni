<?php

namespace App\Http\Requests;

use App\Models\Participant;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ParticipantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => is_string($this->email) ? mb_strtolower(trim($this->email)) : $this->email,
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
        ]);
    }

    public function rules(): array
    {
        /** @var Participant|null $participant */
        $participant = $this->route('participant');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required', 'string', 'max:255', 'email:rfc,filter',
                Rule::unique('participants', 'email')->ignore($participant?->id),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Zadejte jméno účastníka.',
            'name.max' => 'Jméno může mít nejvýše 255 znaků.',
            'email.required' => 'Zadejte e-mail účastníka.',
            'email.email' => 'Zadejte platnou e-mailovou adresu.',
            'email.unique' => 'Účastník s tímto e-mailem už existuje.',
            'email.max' => 'E-mail může mít nejvýše 255 znaků.',
        ];
    }
}
