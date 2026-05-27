<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProcessingLog extends Model
{
    protected $fillable = [
        'loggable_type', 'loggable_id', 'level', 'stage', 'message', 'context',
    ];

    protected $casts = [
        'context' => 'array',
    ];

    public function loggable()
    {
        return $this->morphTo();
    }
}
