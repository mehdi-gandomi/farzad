<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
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

    public function quantityAt(?int $warehouseId): int
    {
        Warehouse::requireInFactory($warehouseId, $this->factory_id);

        return $this->readWarehouseQuantity($warehouseId);
    }

    /** Use only while holding the spare-part lock for approval, issue or transfer. */
    public function availableQuantityAt(?int $warehouseId, bool $currentRead = false): int
    {
        Warehouse::requireInFactory($warehouseId, $this->factory_id);
        $query = $this->approvedReservations()->where('warehouse_id', $warehouseId);
        $reserved = $currentRead ? $query->lockForUpdate()->get(['id', 'quantity'])->sum('quantity') : $query->sum('quantity');

        return $this->readWarehouseQuantity($warehouseId, $currentRead) - (int) $reserved;
    }

    public function recordMovement(int $quantityChange, User $user, ?string $notes = null, ?int $warehouseId = null): void
    {
        DB::transaction(function () use ($quantityChange, $user, $notes, $warehouseId): void {
            $part = static::where('factory_id', $this->factory_id)->lockForUpdate()->findOrFail($this->getKey());
            $part->applyMovement($quantityChange, $user, $notes, $warehouseId);
        }, attempts: 3);
    }

    public function transfer(int $quantity, ?int $from, ?int $to, User $user, ?string $notes = null): void
    {
        if ($from === $to) {
            throw ValidationException::withMessages(['target_warehouse_id' => __('warehouse.same')]);
        }
        if ($quantity < 1 || $quantity > 2147483647) {
            throw ValidationException::withMessages(['quantity' => __('warehouse.movement_invalid')]);
        }
        Warehouse::requireInFactory($from, $this->factory_id, 'source_warehouse_id');
        Warehouse::requireInFactory($to, $this->factory_id, 'target_warehouse_id');

        DB::transaction(function () use ($quantity, $from, $to, $user, $notes): void {
            $part = static::where('factory_id', $this->factory_id)->lockForUpdate()->findOrFail($this->getKey());
            $reference = (string) Str::uuid();
            $notes ??= __('warehouse.transfer_note');
            $part->applyMovement(-$quantity, $user, $notes, $from, $reference);
            $part->applyMovement($quantity, $user, $notes, $to, $reference);
        }, attempts: 3);
    }

    private function readWarehouseQuantity(?int $warehouseId, bool $currentRead = false): int
    {
        // The unallocated remainder is the main warehouse. Old balances need no rewrite.
        $query = DB::table('warehouse_stocks')->where('spare_part_id', $this->getKey());
        if ($warehouseId !== null) {
            $query->where('warehouse_id', $warehouseId);
        }
        if ($currentRead) {
            $query->lockForUpdate();
        }
        $allocated = (int) $query->get(['quantity'])->sum('quantity');

        return $warehouseId === null ? (int) $this->quantity - $allocated : $allocated;
    }

    private function applyMovement(int $change, User $user, ?string $notes, ?int $warehouseId, ?string $reference = null): void
    {
        Warehouse::requireInFactory($warehouseId, $this->factory_id);
        $total = (int) $this->quantity + $change;
        if ($change === 0 || $total < 0 || $total > 2147483647
            || ($change < 0 && -$change > $this->availableQuantityAt($warehouseId, currentRead: true))) {
            throw ValidationException::withMessages([$reference === null ? 'quantity_change' : 'quantity' => __('warehouse.movement_invalid')]);
        }

        if ($warehouseId !== null) {
            DB::table('warehouse_stocks')->updateOrInsert(
                ['warehouse_id' => $warehouseId, 'spare_part_id' => $this->getKey()],
                ['quantity' => $this->readWarehouseQuantity($warehouseId, currentRead: true) + $change],
            );
        }
        $this->quantity = $total;
        $this->save();
        $this->movements()->create([
            'warehouse_id' => $warehouseId, 'transfer_reference' => $reference,
            'quantity_change' => $change, 'recorded_by' => $user->id, 'notes' => $notes,
        ]);
    }
}
