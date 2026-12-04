<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'equipment_id',
    'score_safety',
    'score_operations',
    'score_quality',
    'score_maintainability',
    'total_score',
    'criticality_rank',
    'notes',
    'assessed_by',
    'assessed_at',
])]
class EquipmentCriticality extends Model
{
    protected $table = 'equipment_criticality';

    protected function casts(): array
    {
        return ['assessed_at' => 'datetime'];
    }

    /**
     * محاسبه خودکار امتیاز کل و رتبه قبل از ذخیره
     */
    protected static function booted(): void
    {
        static::saving(function (self $model): void {
            $model->total_score = $model->score_safety
                + $model->score_operations
                + $model->score_quality
                + $model->score_maintainability;

            $model->criticality_rank = match (true) {
                $model->total_score >= 75 => 'A',
                $model->total_score >= 50 => 'B',
                default => 'C',
            };
        });
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function assessedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assessed_by');
    }
}
