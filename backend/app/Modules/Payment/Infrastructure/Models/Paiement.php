<?php

namespace App\Modules\Payment\Infrastructure\Models;

use App\Modules\Payment\Domain\StatutPaiement;
use Database\Factories\PaiementFactory;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id_paiement
 * @property int $mission_id
 * @property int $client_id
 * @property string $statut
 * @property int $montant_fcfa
 * @property string $cle_idempotence
 * @property string|null $psp_transaction_id
 * @property Carbon $initie_le
 * @property Carbon|null $versement_envoye_le
 * @property Carbon|null $cloture_le
 */
final class Paiement extends Model
{
    use HasFactory;

    protected $table = 'paiements';

    protected $primaryKey = 'id_paiement';

    public $timestamps = false;

    protected $fillable = [
        'mission_id',
        'client_id',
        'statut',
        'montant_fcfa',
        'cle_idempotence',
        'psp_transaction_id',
        'versement_envoye_le',
        'cloture_le',
    ];

    protected function casts(): array
    {
        return [
            'montant_fcfa' => 'integer',
            'initie_le' => 'datetime',
            'versement_envoye_le' => 'datetime',
            'cloture_le' => 'datetime',
        ];
    }

    /**
     * @return Attribute<StatutPaiement, StatutPaiement>
     */
    protected function statut(): Attribute
    {
        return Attribute::make(
            get: fn (string $value) => StatutPaiement::from($value),
            set: fn (StatutPaiement $enum) => $enum->value,
        );
    }

    public function confirmations(): HasMany
    {
        return $this->hasMany(ConfirmationPaiement::class, 'paiement_id');
    }

    public function ecritures(): HasMany
    {
        return $this->hasMany(Ecriture::class, 'paiement_id');
    }

    public function litige(): HasMany
    {
        return $this->hasMany(Litige::class, 'paiement_id');
    }

    protected static function newFactory(): PaiementFactory
    {
        return PaiementFactory::new();
    }
}
