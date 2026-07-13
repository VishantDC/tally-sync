<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    protected $fillable = [
        'name',
        'admission_no',
        'mobile',
        'parent_name',
        'address',
        'course',
        'batch',
        'total_fees',
        'admission_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'admission_date' => 'date',
            'total_fees' => 'decimal:2',
        ];
    }

    public function tallySync(): HasOne
    {
        return $this->hasOne(StudentTallySync::class);
    }

    public function feeReceipts(): HasMany
    {
        return $this->hasMany(FeeReceipt::class);
    }

    public function totalPaid(): float
    {
        return (float) $this->feeReceipts()->sum('amount_paid');
    }

    public function balanceDue(): float
    {
        return max(0, (float) $this->total_fees - $this->totalPaid());
    }
}
