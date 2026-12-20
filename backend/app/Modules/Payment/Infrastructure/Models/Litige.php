<?php

namespace App\Modules\Payment\Infrastructure\Models;

use App\Modules\Identity\Infrastructure\Models\Utilisateur;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_litige
 * @property int $paiement_id
 * @property string $statut
 * @property string|null $motif
 * @property int|null $decide_par
 * @property Carbon $ouvert_le
 * @property Carbon|null $decide_le
 */
final class Litige extends Model
{
    use HasFactory;

    protected $table = 'litiges';

    protected $primaryKey = 'id_litige';

    public $timestamps = false;

    protected $fillable = [
        'paiement_id',
        'statut',
        'motif',
        'decide_par',
        'ouvert_le',
        'decide_le',
    ];

    protected function casts(): array
    {
        return [
            'ouvert_le' => 'datetime',
            'decide_le' => 'datetime',
        ];
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }

    public function decideur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'decide_par');
    }

    protected static function newFactory(): \App\Modules\Payment\Infrastructure\Database\Factories\LitigeFactory
    {
        return \App\Modules\Payment\Infrastructure\Database\Factories\LitigeFactory::new();
    }
}
