<?php

namespace App\Modules\Payment\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_ecriture
 * @property int $paiement_id
 * @property string $type
 * @property int $montant_fcfa
 * @property string|null $description
 * @property Carbon $cree_le
 */
final class Ecriture extends Model
{
    use HasFactory;

    protected $table = 'ecritures';

    protected $primaryKey = 'id_ecriture';

    public $timestamps = false;

    protected $fillable = [
        'paiement_id',
        'type',
        'montant_fcfa',
        'description',
        'cree_le',
    ];

    protected function casts(): array
    {
        return [
            'montant_fcfa' => 'integer',
            'cree_le' => 'datetime',
        ];
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    protected static function newFactory(): \App\Modules\Payment\Infrastructure\Database\Factories\EcritureFactory
    {
        return \App\Modules\Payment\Infrastructure\Database\Factories\EcritureFactory::new();
    }
}
