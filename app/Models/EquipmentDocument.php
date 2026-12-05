<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'equipment_id',
    'document_type',
    'title',
    'document_code',
    'path',
    'status',
    'notes',
    'uploaded_by',
])]
class EquipmentDocument extends Model
{
    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public static function documentTypeLabel(string $type): string
    {
        $labels = __('maintenance_records.document_types');

        return $labels[$type] ?? $type;
    }
}
