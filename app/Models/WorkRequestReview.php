<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'source_request_id',
    'factory_id',
    'section_id',
    'reviewer_id',
    'reviewer_name',
    'confirmed',
    'reason',
    'reviewed_at',
])]
class WorkRequestReview extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'confirmed' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }
}
