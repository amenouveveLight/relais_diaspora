<?php

namespace App\Modules\Requests\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id_ligne
 * @property int $demande_id
 * @property string $libelle
 * @property int $quantite
 * @property int|null $prix_max
 */
class LigneCourse extends Model
{
    public $timestamps = false;

    protected $table = 'lignes_course';

    protected $primaryKey = 'id_ligne';

    protected $fillable = ['libelle', 'quantite', 'prix_max'];

    protected function casts(): array
    {
        return [
            'quantite' => 'integer',
            'prix_max' => 'integer',
        ];
    }
}
