<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'participant_id' => ['required', 'integer', 'exists:participants,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'participant_id.required' => 'Vyberte účastníka.',
            'participant_id.exists' => 'Vybraný účastník neexistuje.',
        ];
    }
}
