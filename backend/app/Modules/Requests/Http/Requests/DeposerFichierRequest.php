<?php

namespace App\Modules\Requests\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;

final class DeposerFichierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $tailleMax = $this->getTailleMaxFichier();

        return [
            'fichier' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', "max:{$tailleMax}"],
            'usage' => ['required', 'string', 'in:PREUVE,DEVIS,PIECE,RECEPU'],
        ];
    }

    public function messages(): array
    {
        return [
            'fichier.required' => 'Le fichier est requis.',
            'fichier.file' => 'Le fichier doit être un fichier valide.',
            'fichier.image' => 'Le fichier doit être une image.',
            'fichier.mimes' => 'Le fichier doit être au format jpg, jpeg, png ou webp.',
            'fichier.max' => 'Le fichier ne doit pas dépasser :max kilo-octets.',
            'usage.required' => 'L\'usage du fichier est requis.',
            'usage.in' => 'L\'usage doit être PREUVE, DEVIS, PIECE ou RECEPU.',
        ];
    }

    private function getTailleMaxFichier(): int
    {
        $tailleMax = DB::table('parametres')
            ->where('cle', 'taille_max_fichier')
            ->value('valeur');

        return (int) ($tailleMax ?? 5120);
    }
}
