<?php

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Identity\Domain\StatutValidation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DecisionValidationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'decision' => ['required', 'string', Rule::in([
                StatutValidation::Valide->value,
                StatutValidation::Refuse->value,
            ])],
        ];
    }

    public function decision(): StatutValidation
    {
        return StatutValidation::from($this->validated('decision'));
    }
}
