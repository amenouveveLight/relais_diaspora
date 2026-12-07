<?php

namespace App\Modules\Identity\Infrastructure\Models;

use App\Modules\Identity\Domain\StatutValidation;
use App\Modules\Identity\Domain\TypeIntervenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_profil
 * @property int $utilisateur_id
 * @property TypeIntervenant $type_intervenant
 * @property StatutValidation $statut_validation
 * @property int|null $valide_par
 * @property Carbon|null $valide_le
 */
class ProfilIntervenant extends Model
{
    public $timestamps = false;

    protected $table = 'profils_intervenant';

    protected $primaryKey = 'id_profil';

    protected $fillable = ['utilisateur_id', 'type_intervenant'];

    protected function casts(): array
    {
        return [
            'type_intervenant' => TypeIntervenant::class,
            'statut_validation' => StatutValidation::class,
            'valide_le' => 'datetime',
        ];
    }

    /** @return BelongsTo<Utilisateur, $this> */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id', 'id_utilisateur');
    }

    /** @return BelongsTo<Utilisateur, $this> */
    public function validePar(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'valide_par', 'id_utilisateur');
    }
}
