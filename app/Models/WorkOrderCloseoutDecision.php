<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['reviewer_id', 'reviewer_name', 'step', 'decision', 'reason', 'created_at'])]
class WorkOrderCloseoutDecision extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }
}
