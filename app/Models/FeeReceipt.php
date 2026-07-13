<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FeeReceipt extends Model
{
    protected $fillable = [
        'student_id',
        'receipt_number',
        'receipt_date',
        'amount_paid',
        'payment_mode',
        'payment_ledger',
        'remarks',
        'tally_synced_at',
        'tally_sync_error',
    ];

    protected function casts(): array
    {
        return [
            'receipt_date' => 'date',
            'amount_paid' => 'decimal:2',
            'tally_synced_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
