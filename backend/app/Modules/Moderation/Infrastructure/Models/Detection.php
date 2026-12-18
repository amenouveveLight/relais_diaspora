<?php

namespace App\Modules\Moderation\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id_detection
 * @property int $utilisateur_id
 * @property string $type_contenu
 * @property int|null $contenu_id
 * @property string $type_detection
 * @property int $score
 * @property string $texte_original
 * @property string $texte_normalise
 * @property array $detections
 * @property string $decision
 * @property Carbon $date_detection
 */
class Detection extends Model
{
    public const CREATED_AT = 'date_detection';

    public const UPDATED_AT = null;

    protected $table = 'detections';

    protected $primaryKey = 'id_detection';

    protected $fillable = [
        'utilisateur_id',
        'type_contenu',
        'contenu_id',
        'type_detection',
        'score',
        'texte_original',
        'texte_normalise',
        'detections',
        'decision',
    ];

    protected function casts(): array
    {
        return [
            'detections' => 'array',
            'date_detection' => 'datetime',
        ];
    }
}
