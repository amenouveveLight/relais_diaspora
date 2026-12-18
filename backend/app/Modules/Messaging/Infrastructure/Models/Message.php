<?php

namespace App\Modules\Messaging\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id_message
 * @property int $demande_id
 * @property int $auteur_id
 * @property string $texte
 * @property Carbon $date_creation
 */
class Message extends Model
{
    public const CREATED_AT = 'date_creation';

    public const UPDATED_AT = null;

    protected $table = 'messages';

    protected $primaryKey = 'id_message';

    protected $fillable = ['demande_id', 'auteur_id', 'texte'];

    protected $hidden = ['auteur_id'];

    protected function casts(): array
    {
        return ['date_creation' => 'datetime'];
    }
}
