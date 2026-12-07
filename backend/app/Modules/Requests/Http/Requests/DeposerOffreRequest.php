<?php

namespace App\Modules\Requests\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class DeposerOffreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'proposition' => ['required', 'string', 'max:2000'],
            'montant' => ['required', 'integer', 'min:1'],
            'delai_jours' => ['required', 'integer', 'min:1', 'max:365'],
        ];
    }
}
