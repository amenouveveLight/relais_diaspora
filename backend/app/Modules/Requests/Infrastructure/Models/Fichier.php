<?php

namespace App\Modules\Requests\Infrastructure\Models;

use App\Modules\Identity\Infrastructure\Models\ProfilIntervenant;
use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use App\Modules\Requests\Domain\UsageFichier;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_fichier
 * @property int|null $etape_id
 * @property int|null $offre_id
 * @property int|null $profil_id
 * @property UsageFichier $usage
 * @property string $type_mime
 * @property int $taille
 * @property string $empreinte
 * @property string $nom_stockage
 * @property int $depose_par
 * @property Carbon $date_depot
 * @property EtapeMission|null $etape
 * @property Offre|null $offre
 * @property ProfilIntervenant|null $profil
 * @property Utilisateur $deposant
 */
class Fichier extends Model
{
    public const CREATED_AT = 'date_depot';

    public const UPDATED_AT = null;

    protected $table = 'fichiers';

    protected $primaryKey = 'id_fichier';

    protected $fillable = ['etape_id', 'offre_id', 'profil_id', 'usage', 'type_mime', 'taille', 'empreinte', 'nom_stockage', 'depose_par'];

    protected function casts(): array
    {
        return [
            'usage' => UsageFichier::class,
            'date_depot' => 'datetime',
        ];
    }

    /** @return BelongsTo<EtapeMission, $this> */
    public function etape(): BelongsTo
    {
        return $this->belongsTo(EtapeMission::class, 'etape_id', 'id_etape');
    }

    /** @return BelongsTo<Offre, $this> */
    public function offre(): BelongsTo
    {
        return $this->belongsTo(Offre::class, 'offre_id', 'id_offre');
    }

    /** @return BelongsTo<ProfilIntervenant, $this> */
    public function profil(): BelongsTo
    {
        return $this->belongsTo(ProfilIntervenant::class, 'profil_id', 'id_profil');
    }

    /** @return BelongsTo<Utilisateur, $this> */
    public function deposant(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'depose_par', 'id_utilisateur');
    }
}
