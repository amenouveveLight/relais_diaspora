<?php

namespace App\Modules\Requests\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;

class TransitionDemandeOffre extends Model
{
    protected $table = 'transitions_demandes_offres';

    protected $primaryKey = 'id_transition';

    public $timestamps = false;

    protected $fillable = [
        'demande_id',
        'offre_id',
        'ancien_statut',
        'nouveau_statut',
        'acteur_id',
        'acteur_type',
        'motif_code',
        'date_creation',
    ];

    protected $casts = [
        'date_creation' => 'datetime',
    ];
}
