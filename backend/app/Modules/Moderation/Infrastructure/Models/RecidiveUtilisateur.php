<?php

namespace App\Modules\Moderation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id_recedive
 * @property int $utilisateur_id
 * @property int $compteur_detections
 * @property Carbon|null $derniere_detection
 * @property bool $restreint
 * @property Carbon|null $date_restriction
 * @property int|null $restreint_par
 */
class RecidiveUtilisateur extends Model
{
    public $timestamps = false;

    protected $table = 'recidives_utilisateurs';

    protected $primaryKey = 'id_recedive';

    protected $fillable = [
        'utilisateur_id',
        'compteur_detections',
        'derniere_detection',
        'restreint',
        'date_restriction',
        'restreint_par',
    ];

    protected function casts(): array
    {
        return [
            'compteur_detections' => 'integer',
            'restreint' => 'boolean',
            'derniere_detection' => 'datetime',
            'date_restriction' => 'datetime',
        ];
    }
}
