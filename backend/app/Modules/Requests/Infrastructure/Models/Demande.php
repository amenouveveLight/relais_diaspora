<?php

namespace App\Modules\Requests\Infrastructure\Models;

use App\Modules\Requests\Domain\StatutDemande;
use App\Modules\Requests\Domain\TypeDemande;
use Database\Factories\DemandeFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id_demande
 * @property int $demandeur_id
 * @property TypeDemande $type
 * @property string $titre
 * @property string $description
 * @property string $lieu
 * @property int|null $budget_max
 * @property Carbon|null $delai_souhaite
 * @property array<string, mixed>|null $details
 * @property string|null $adresse_precise
 * @property StatutDemande $statut
 * @property Carbon $date_creation
 * @property Carbon|null $date_modification
 * @property Carbon|null $date_cloture
 * @property string|null $motif_annulation
 */
class Demande extends Model
{
    use HasFactory;

    public const CREATED_AT = 'date_creation';

    public const UPDATED_AT = null;

    protected $table = 'demandes';

    protected $primaryKey = 'id_demande';

    /** Le demandeur et le statut sont posés par le cas d'usage, jamais par l'assignation de masse. */
    protected $fillable = [
        'type', 'titre', 'description', 'lieu',
        'budget_max', 'delai_souhaite', 'details', 'adresse_precise',
    ];

    /** L'adresse précise n'est jamais sérialisée par défaut : seul l'intervenant retenu la verra. */
    protected $hidden = ['adresse_precise'];

    protected function casts(): array
    {
        return [
            'type' => TypeDemande::class,
            'statut' => StatutDemande::class,
            'budget_max' => 'integer',
            'delai_souhaite' => 'date',
            'details' => 'array',
            'date_creation' => 'datetime',
            'date_modification' => 'datetime',
            'date_cloture' => 'datetime',
        ];
    }

    /** @return HasMany<LigneCourse, $this> */
    public function lignes(): HasMany
    {
        return $this->hasMany(LigneCourse::class, 'demande_id', 'id_demande');
    }

    /** @return HasOne<Mission, $this> */
    public function mission(): HasOne
    {
        return $this->hasOne(Mission::class, 'demande_id', 'id_demande');
    }

    protected static function newFactory(): DemandeFactory
    {
        return DemandeFactory::new();
    }
}
