<?php

// Modèle FactureAchat
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class FactureAchat extends Model
{
    use HasFactory;

    protected $table = 'factures_achat';

    protected $fillable = [
        'numero_facture',
        'date_facture',
        'raison_sociale',
        'ice',
        'montant_ht',
        'taux_tva',
        'montant_tva',
        'montant_ttc',
        'file_path'
    ];

    protected $casts = [
        // 'date_facture' => 'date',
        'montant_ht' => 'decimal:2',
        'taux_tva' => 'decimal:2',
        // 'montant_tva' => 'decimal:2',
        'montant_ttc' => 'decimal:2'
    ];
}

