<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Transaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'contact_id', 'invoice_id', 'type', 'omschrijving',
        'categorie', 'bedrag', 'btw_tarief', 'btw_bedrag', 'datum',
        'referentie', 'notities',
    ];

    protected $casts = [
        'datum' => 'date',
        'bedrag' => 'decimal:2',
        'btw_bedrag' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function getBedragExclBtwAttribute(): float
    {
        return round($this->bedrag - $this->btw_bedrag, 2);
    }
}
