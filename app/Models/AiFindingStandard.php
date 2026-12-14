<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AiFindingStandard extends Model
{
    protected $fillable = [
        'finding',
        'answer',
        'normalized_hash',
        'usage_count',
        'last_used_at',
        'source_report_type',
        'source_report_id',
        'created_by_user_id',
        'updated_by_user_id',
    ];

    protected $casts = [
        'usage_count' => 'integer',
        'last_used_at' => 'datetime',
    ];
}
