<?php

namespace App\Modules\Identity\Infrastructure\Models;

use App\Modules\Identity\Domain\Role;
use App\Modules\Identity\Domain\StatutUtilisateur;
use App\Modules\Identity\Infrastructure\Database\Factories\UtilisateurFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property int $id_utilisateur
 * @property string $nom
 * @property string $pseudonyme
 * @property string $email
 * @property string $telephone
 * @property string $mot_de_passe
 * @property Role $role
 * @property StatutUtilisateur $statut
 * @property Carbon $politique_acceptee_le
 * @property Carbon|null $supprime_le
 */
class Utilisateur extends Authenticatable
{
    use HasApiTokens;

    /** @use HasFactory<UtilisateurFactory> */
    use HasFactory;

    use SoftDeletes;

    public const CREATED_AT = 'date_creation';

    public const UPDATED_AT = null;

    public const DELETED_AT = 'supprime_le';

    protected $table = 'utilisateurs';

    protected $primaryKey = 'id_utilisateur';

    /** Rôle et statut sont posés par les cas d'usage, jamais par l'assignation de masse. */
    protected $fillable = ['nom', 'pseudonyme', 'email', 'telephone', 'mot_de_passe', 'politique_acceptee_le'];

    /** Contacts privés : jamais sérialisés par défaut. Une Resource les expose au seul propriétaire. */
    protected $hidden = ['nom', 'email', 'telephone', 'mot_de_passe'];

    protected function casts(): array
    {
        return [
            'mot_de_passe' => 'hashed',
            'role' => Role::class,
            'statut' => StatutUtilisateur::class,
            'politique_acceptee_le' => 'datetime',
        ];
    }

    public function getAuthPasswordName(): string
    {
        return 'mot_de_passe';
    }

    public function getRememberTokenName(): string
    {
        return '';
    }

    /** @return HasOne<ProfilIntervenant, $this> */
    public function profilIntervenant(): HasOne
    {
        return $this->hasOne(ProfilIntervenant::class, 'utilisateur_id', 'id_utilisateur');
    }

    /** @return HasMany<CodeOtp, $this> */
    public function codesOtp(): HasMany
    {
        return $this->hasMany(CodeOtp::class, 'utilisateur_id', 'id_utilisateur');
    }

    protected static function newFactory(): UtilisateurFactory
    {
        return UtilisateurFactory::new();
    }
}
