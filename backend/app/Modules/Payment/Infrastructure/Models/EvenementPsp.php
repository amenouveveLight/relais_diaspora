<?php

namespace App\Modules\Payment\Infrastructure\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * @property int $id_evenement
 * @property string $event_id
 * @property string $type_evenement
 * @property array $payload
 * @property Carbon $recu_le
 */
final class EvenementPsp extends Model
{
    use HasFactory;

    protected $table = 'evenements_psp';

    protected $primaryKey = 'id_evenement';

    public $timestamps = false;

    protected $fillable = [
        'event_id',
        'type_evenement',
        'payload',
        'recu_le',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'recu_le' => 'datetime',
        ];
    }

    protected static function newFactory(): \App\Modules\Payment\Infrastructure\Database\Factories\EvenementPspFactory
    {
        return \App\Modules\Payment\Infrastructure\Database\Factories\EvenementPspFactory::new();
    }
}
