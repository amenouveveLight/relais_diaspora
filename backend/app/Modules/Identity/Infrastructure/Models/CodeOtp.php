<?php

namespace App\Modules\Identity\Infrastructure\Models;

use App\Modules\Identity\Domain\FinaliteOtp;
use Illuminate\Database\Eloquent\Model;

class CodeOtp extends Model
{
    public $timestamps = false;

    protected $table = 'codes_otp';

    protected $primaryKey = 'id_otp';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'finalite' => FinaliteOtp::class,
            'expire_le' => 'datetime',
            'utilise_le' => 'datetime',
            'tentatives' => 'integer',
        ];
    }
}
