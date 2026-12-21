<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NteKelompokBulanan extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'bulan' => 'integer',
            'tahun' => 'integer',
            'nte_langsung' => 'decimal:2',
            'nte_tidak_langsung' => 'decimal:2',
            'total_nte' => 'decimal:2',
        ];
    }

    public function kelompok(): BelongsTo
    {
        return $this->belongsTo(Kelompok::class);
    }
}
