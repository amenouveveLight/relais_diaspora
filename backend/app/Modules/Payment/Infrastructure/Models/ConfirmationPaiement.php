<?php

namespace App\Modules\Payment\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_confirmation
 * @property int $paiement_id
 * @property string $role
 * @property Carbon $confirme_le
 */
final class ConfirmationPaiement extends Model
{
    protected $table = 'confirmations_paiement';

    protected $primaryKey = 'id_confirmation';

    public $timestamps = false;

    protected $fillable = [
        'paiement_id',
        'role',
        'confirme_le',
    ];

    protected function casts(): array
    {
        return [
            'confirme_le' => 'datetime',
        ];
    }

    public function paiement(): BelongsTo
    {
        return $this->belongsTo(Paiement::class, 'paiement_id');
    }
}
