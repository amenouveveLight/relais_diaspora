<?php

namespace App\Modules\Identity\Infrastructure\Models;

use App\Modules\Identity\Domain\FinaliteOtp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id_otp
 * @property int $utilisateur_id
 * @property FinaliteOtp $finalite
 * @property string $code_hash
 * @property Carbon $expire_le
 * @property int $tentatives
 * @property Carbon|null $utilise_le
 */
class CodeOtp extends Model
{
    public $timestamps = false;

    protected $table = 'codes_otp';

    protected $primaryKey = 'id_otp';

    protected $guarded = [];

    protected $hidden = ['code_hash'];

    protected function casts(): array
    {
        return [
            'finalite' => FinaliteOtp::class,
            'expire_le' => 'datetime',
            'utilise_le' => 'datetime',
            'tentatives' => 'integer',
        ];
    }

    /** @return BelongsTo<Utilisateur , $this> */
    public function utilisateur(): BelongsTo
    {
        return $this->belongsTo(Utilisateur::class, 'utilisateur_id', 'id_utilisateur');
    }

    public function estUtilisable(): bool
    {
        return $this->utilise_le === null
            && $this->expire_le->isFuture();
    }
}
