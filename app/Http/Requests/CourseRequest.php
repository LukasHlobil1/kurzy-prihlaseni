<?php

namespace App\Http\Requests;

use App\Models\Course;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CourseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'code' => is_string($this->code) ? mb_strtoupper(trim($this->code)) : $this->code,
            'name' => is_string($this->name) ? trim($this->name) : $this->name,
        ]);
    }

    public function rules(): array
    {
        /** @var Course|null $course */
        $course = $this->route('course');

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required', 'string', 'max:50', 'regex:/^[A-Z0-9_-]+$/',
                Rule::unique('courses', 'code')->ignore($course?->id),
            ],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'starts_at' => ['required', 'date'],
        ];
    }

    /** Při úpravě nesmí nová kapacita klesnout pod počet už obsazených míst. */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                /** @var Course|null $course */
                $course = $this->route('course');
                if (! $course || $validator->errors()->has('capacity')) {
                    return;
                }
                $occupied = $course->activeEnrollments()->count();
                if ((int) $this->input('capacity') < $occupied) {
                    $validator->errors()->add(
                        'capacity',
                        "Kapacitu nelze snížit pod počet obsazených míst ($occupied)."
                    );
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Zadejte název kurzu.',
            'name.max' => 'Název kurzu může mít nejvýše 255 znaků.',
            'code.required' => 'Zadejte kód kurzu.',
            'code.unique' => 'Kurz s tímto kódem už existuje. Kód musí být jedinečný.',
            'code.regex' => 'Kód může obsahovat jen písmena A–Z, číslice, pomlčku a podtržítko.',
            'code.max' => 'Kód kurzu může mít nejvýše 50 znaků.',
            'capacity.required' => 'Zadejte kapacitu kurzu.',
            'capacity.integer' => 'Kapacita musí být celé číslo.',
            'capacity.min' => 'Kapacita musí být větší než 0.',
            'capacity.max' => 'Kapacita je příliš vysoká.',
            'starts_at.required' => 'Zadejte termín začátku kurzu.',
            'starts_at.date' => 'Termín začátku není platné datum.',
        ];
    }
}
