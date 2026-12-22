<?php

namespace App\Modules\Requests\Infrastructure\Models;

use App\Modules\Requests\Domain\StatutOffre;
use Database\Factories\OffreFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id_offre
 * @property int $demande_id
 * @property int $intervenant_id
 * @property string $proposition
 * @property int $montant
 * @property int $delai_jours
 * @property StatutOffre $statut
 * @property Carbon $date_creation
 * @property Carbon|null $date_modification
 * @property Carbon|null $date_cloture
 * @property string|null $motif_retrait
 */
class Offre extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_creation';

    public const UPDATED_AT = null;

    protected $table = 'offres';

    protected $primaryKey = 'id_offre';

    /** La demande, l'intervenant et le statut sont posés par le cas d'usage, jamais par le corps de la requête. */
    protected $fillable = ['proposition', 'montant', 'delai_jours'];

    protected function casts(): array
    {
        return [
            'statut' => StatutOffre::class,
            'montant' => 'integer',
            'delai_jours' => 'integer',
            'date_creation' => 'datetime',
            'date_modification' => 'datetime',
            'date_cloture' => 'datetime',
        ];
    }

    /** @return BelongsTo<Demande, $this> */
    public function demande(): BelongsTo
    {
        return $this->belongsTo(Demande::class, 'demande_id', 'id_demande');
    }

    /** @return HasOne<Mission, $this> */
    public function mission(): HasOne
    {
        return $this->hasOne(Mission::class, 'offre_id', 'id_offre');
    }

    protected static function newFactory(): OffreFactory
    {
        return OffreFactory::new();
    }
}
