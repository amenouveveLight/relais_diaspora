<?php

namespace App\Modules\Requests\Infrastructure\Models;

use App\Modules\Requests\Domain\StatutMission;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id_etape
 * @property int $mission_id
 * @property int $acteur_id
 * @property StatutMission $statut
 * @property string|null $description
 * @property Carbon $date_creation
 * @property Mission $mission
 * @property Collection<int, Fichier> $fichiers
 */
class EtapeMission extends Model
{
    public const CREATED_AT = 'date_creation';

    public const UPDATED_AT = null;

    protected $table = 'etapes_mission';

    protected $primaryKey = 'id_etape';

    protected $fillable = ['mission_id', 'acteur_id', 'statut', 'description'];

    protected function casts(): array
    {
        return [
            'statut' => StatutMission::class,
            'date_creation' => 'datetime',
        ];
    }

    /** @return BelongsTo<Mission, $this> */
    public function mission(): BelongsTo
    {
        return $this->belongsTo(Mission::class, 'mission_id', 'id_mission');
    }

    /** @return HasMany<Fichier, $this> */
    public function fichiers(): HasMany
    {
        return $this->hasMany(Fichier::class, 'etape_id', 'id_etape');
    }
}
