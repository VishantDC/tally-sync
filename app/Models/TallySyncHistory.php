<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class TallySyncHistory extends Model
{
    protected $fillable = [
        'direction',
        'operation',
        'entity_type',
        'entity_id',
        'company_name',
        'tally_url',
        'request_xml',
        'response_raw',
        'status',
        'created_count',
        'altered_count',
        'errors_count',
        'success',
        'error_message',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'success' => 'boolean',
            'meta' => 'array',
            'created_count' => 'integer',
            'altered_count' => 'integer',
            'errors_count' => 'integer',
        ];
    }

    public function entity(): MorphTo
    {
        return $this->morphTo();
    }
}
