<?php

namespace App\Models;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

#[Fillable(['factory_id', 'code', 'name'])]
class Warehouse extends Model
{
    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public static function options(?int $factoryId = null): array
    {
        $factoryId ??= Filament::getTenant()?->getKey();

        return [0 => __('warehouse.main')] + static::query()->where('factory_id', $factoryId)
            ->orderBy('name')->pluck('name', 'id')->all();
    }

    public static function requireInFactory(?int $warehouseId, int $factoryId, string $key = 'warehouse_id'): void
    {
        if ($warehouseId !== null && ! static::query()->where('factory_id', $factoryId)->whereKey($warehouseId)->exists()) {
            throw ValidationException::withMessages([$key => __('warehouse.invalid')]);
        }
    }

    public static function selected(mixed $value): ?int
    {
        if ($value === null || $value === 0 || $value === '0') {
            return null;
        }
        if (! is_int($value) && (! is_string($value) || ! ctype_digit($value))) {
            throw ValidationException::withMessages(['warehouse_id' => __('warehouse.invalid')]);
        }

        return (int) $value;
    }
}
