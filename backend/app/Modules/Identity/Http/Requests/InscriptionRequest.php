<?php

namespace App\Modules\Identity\Http\Requests;

use App\Modules\Moderation\Domain\ReglesDetection;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

class InscriptionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'pseudonyme' => trim((string) $this->input('pseudonyme')),
        ]);
    }

    /** @return array<int, \Closure> */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('pseudonyme')) {
                    return;
                }

                if (ReglesDetection::detecterToutes((string) $this->input('pseudonyme')) !== []) {
                    $validator->errors()->add('pseudonyme', 'Le pseudonyme ne peut pas contenir de coordonnées ni proposer un contact.');
                }
            },
        ];
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'nom' => ['required', 'string', 'max:100'],
            // Le pseudonyme est public : pas de suite de 6 chiffres ou plus, qui ressemblerait à un numéro.
            'pseudonyme' => ['required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9_]+$/', 'not_regex:/\d{6,}/', Rule::unique('utilisateurs', 'pseudonyme')],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('utilisateurs', 'email')],
            'telephone' => ['required', 'string', 'regex:/^\+?[0-9 ]{8,20}$/'],
            'mot_de_passe' => ['required', 'confirmed', Password::min(10)->letters()->numbers()],
            'politique_acceptee' => ['accepted'],
            'role' => ['required', Rule::in(['CLIENT', 'INTERVENANT'])],
            'type_intervenant' => ['required_if:role,INTERVENANT', 'prohibited_if:role,CLIENT', Rule::in(['LIVREUR', 'PRESTATAIRE', 'GARDIEN'])],
        ];
    }
}
