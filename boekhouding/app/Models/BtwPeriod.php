<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BtwPeriod extends Model
{
    protected $fillable = [
        'user_id', 'jaar', 'kwartaal', 'btw_te_betalen',
        'btw_te_vorderen', 'saldo', 'ingediend', 'ingediend_op',
    ];

    protected $casts = [
        'ingediend' => 'boolean',
        'ingediend_op' => 'date',
        'btw_te_betalen' => 'decimal:2',
        'btw_te_vorderen' => 'decimal:2',
        'saldo' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getLabelAttribute(): string
    {
        return "Q{$this->kwartaal} {$this->jaar}";
    }
}
