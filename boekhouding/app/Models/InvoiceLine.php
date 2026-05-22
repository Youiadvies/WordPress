<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceLine extends Model
{
    protected $fillable = [
        'invoice_id', 'omschrijving', 'aantal', 'eenheidsprijs',
        'btw_tarief', 'btw_bedrag', 'totaal', 'volgorde',
    ];

    protected $casts = [
        'aantal' => 'decimal:2',
        'eenheidsprijs' => 'decimal:2',
        'btw_bedrag' => 'decimal:2',
        'totaal' => 'decimal:2',
    ];

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public static function bereken(float $aantal, float $prijs, int $btwTarief): array
    {
        $netto = round($aantal * $prijs, 2);
        $btw = round($netto * ($btwTarief / 100), 2);
        return [
            'btw_bedrag' => $btw,
            'totaal' => $netto + $btw,
        ];
    }
}
