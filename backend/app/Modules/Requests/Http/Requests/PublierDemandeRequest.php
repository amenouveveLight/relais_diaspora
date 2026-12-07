<?php

namespace App\Modules\Requests\Http\Requests;

use App\Modules\Requests\Domain\TypeDemande;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PublierDemandeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $estCourse = $this->input('type') === TypeDemande::Course->value;

        return [
            'type' => ['required', Rule::enum(TypeDemande::class)],
            'titre' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string'],
            'lieu' => ['required', 'string', 'max:255'],
            'budget_max' => [Rule::requiredIf($estCourse), 'nullable', 'integer', 'min:1'],
            'delai_souhaite' => ['nullable', 'date', 'after_or_equal:today'],
            'details' => ['nullable', 'array'],
            'adresse_precise' => ['nullable', 'string'],
            'lignes' => [Rule::requiredIf($estCourse), 'prohibited_unless:type,COURSE', 'array', 'min:1'],
            'lignes.*.libelle' => ['required', 'string', 'max:150'],
            'lignes.*.quantite' => ['required', 'integer', 'min:1'],
            'lignes.*.prix_max' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
