<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contact extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'type', 'bedrijfsnaam', 'naam', 'email', 'telefoon',
        'straat', 'huisnummer', 'postcode', 'stad', 'land',
        'kvk_nummer', 'btw_nummer', 'iban', 'notities',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(Transaction::class);
    }

    public function getDisplayNaamAttribute(): string
    {
        return $this->bedrijfsnaam ?: $this->naam;
    }
}
