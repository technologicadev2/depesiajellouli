<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Presence extends Model
{
    protected $table = 'presence';

    protected $fillable = [
        'no',
        'date',
        'jour',
        'mois',
        'salarie_id',
        'heures',
        'supp_hours',
        'type_heure_supp',
        'statuts',
        'localisation',
        'id_projet',
        'created_by',
        'updated_by',
        'deleted_by',
        'file_path',
    ];

    public function salarie()
    {
        return $this->belongsTo(Salarie::class, 'salarie_id');
    }

    public function projet()
    {
        return $this->belongsTo(Projet::class, 'id_projet');
    }
}
