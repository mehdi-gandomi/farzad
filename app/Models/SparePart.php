<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

#[Fillable(['factory_id', 'supplier_id', 'code', 'name', 'unit', 'barcode', 'unit_cost', 'minimum_quantity', 'description', 'attachment_paths'])]
class SparePart extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['attachment_paths' => 'array'];
    }

    public function owningFactory(): BelongsTo
    {
        return $this->belongsTo(Factory::class, 'factory_id');
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function approvedReservations(): HasMany
    {
        return $this->hasMany(PartRequest::class)->where('status', 'approved');
    }

    /** Pass true only while holding the spare-part row lock. */
    public function availableQuantity(bool $currentRead = false): int
    {
        $reserved = $currentRead
            ? $this->approvedReservations()->lockForUpdate()->get(['id', 'quantity'])->sum('quantity')
            : ($this->approved_reservations_sum_quantity ?? $this->approvedReservations()->sum('quantity'));

        return (int) $this->quantity - (int) $reserved;
    }

    public function recordMovement(int $quantityChange, User $user, ?string $notes = null): void
    {
        DB::transaction(function () use ($quantityChange, $user, $notes): void {
            $part = static::where('factory_id', $this->factory_id)->lockForUpdate()->findOrFail($this->getKey());
            $quantity = $part->quantity + $quantityChange;
            if ($quantityChange === 0 || $quantity < 0 || $quantity > 2147483647
                || ($quantityChange < 0 && -$quantityChange > $part->availableQuantity(currentRead: true))) {
                throw ValidationException::withMessages(['quantity_change' => 'تغییر موجودی معتبر نیست یا موجودی کافی نیست.']);
            }
            $part->quantity = $quantity;
            $part->save();
            $part->movements()->create(['quantity_change' => $quantityChange, 'recorded_by' => $user->id, 'notes' => $notes]);
        }, attempts: 3);
    }
}
