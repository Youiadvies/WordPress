<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'user_id', 'contact_id', 'factuurnummer', 'status',
        'factuurdatum', 'vervaldatum', 'subtotaal', 'btw_bedrag',
        'totaal', 'valuta', 'notities', 'voettekst', 'betaaldatum',
    ];

    protected $casts = [
        'factuurdatum' => 'date',
        'vervaldatum' => 'date',
        'betaaldatum' => 'date',
        'subtotaal' => 'decimal:2',
        'btw_bedrag' => 'decimal:2',
        'totaal' => 'decimal:2',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function contact(): BelongsTo
    {
        return $this->belongsTo(Contact::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(InvoiceLine::class)->orderBy('volgorde');
    }

    public function herbereken(): void
    {
        $subtotaal = $this->lines->sum('totaal') - $this->lines->sum('btw_bedrag');
        $btwBedrag = $this->lines->sum('btw_bedrag');

        $this->update([
            'subtotaal' => $subtotaal,
            'btw_bedrag' => $btwBedrag,
            'totaal' => $subtotaal + $btwBedrag,
        ]);
    }
}
