<?php

namespace App\Modules\Requests\Infrastructure\Models;

use App\Modules\Requests\Domain\StatutMission;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id_mission
 * @property int $demande_id
 * @property int $offre_id
 * @property int $client_id
 * @property int $intervenant_id
 * @property StatutMission $statut
 * @property string|null $code_remise_hash
 * @property Carbon|null $code_remise_consomme_le
 * @property Carbon $date_creation
 * @property Carbon|null $date_modification
 * @property Carbon|null $date_debut
 * @property Carbon|null $date_cloture
 * @property Demande $demande
 * @property Offre $offre
 * @property Collection<int, EtapeMission> $etapes
 */
class Mission extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_creation';

    public const UPDATED_AT = null;

    protected $table = 'missions';

    protected $primaryKey = 'id_mission';

    protected $fillable = [
        'demande_id',
        'offre_id',
        'client_id',
        'intervenant_id',
        'statut',
        'code_remise_hash',
        'code_remise_consomme_le',
        'date_modification',
        'date_debut',
        'date_cloture',
    ];

    protected $hidden = ['code_remise_hash'];

    protected function casts(): array
    {
        return [
            'statut' => StatutMission::class,
            'code_remise_consomme_le' => 'datetime',
            'date_creation' => 'datetime',
            'date_modification' => 'datetime',
            'date_debut' => 'datetime',
            'date_cloture' => 'datetime',
        ];
    }

    /** @return BelongsTo<Demande, $this> */
    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class, 'demande_id', 'id_demande');
    }

    /** @return BelongsTo<Offre, $this> */
    public function offre(): BelongsTo
    {
        return $this->belongsTo(Offre::class, 'offre_id', 'id_offre');
    }

    /** @return HasMany<EtapeMission, $this> */
    public function etapes(): HasMany
    {
        return $this->hasMany(EtapeMission::class, 'mission_id', 'id_mission');
    }

    protected static function newFactory(): \Database\Factories\MissionFactory
    {
        return \Database\Factories\MissionFactory::new();
    }
}
