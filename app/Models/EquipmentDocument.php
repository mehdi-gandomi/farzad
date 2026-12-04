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

    /** عنوان فارسی هر نوع مدرک */
    public static function documentTypeLabel(string $type): string
    {
        return [
            'schematic' => 'نقشه شماتیک و اجزاء',
            'datasheet' => 'شناسنامه دستگاه',
            'wbs_tree' => 'درخت تجهیز WBS',
            'spare_parts_list' => 'لیست قطعات یدکی',
            'pm_plan' => 'طرح‌ریزی نت برنامه‌ریزی شده',
            'emergency_repair_log' => 'برگه ثبت سوابق تعمیرات اضطراری',
            'catalogue' => 'کاتالوگ و بروشورها',
            'electrical_docs' => 'مدارک فنی برق',
            'mechanical_docs' => 'مدارک فنی مکانیک',
            'plc_docs' => 'مدارک فنی PLC',
            'pm_checklist_daily' => 'چک لیست PM روزانه و هفتگی',
            'pm_checklist_monthly' => 'چک لیست PM ماهانه',
            'pm_checklist_annual' => 'چک لیست PM سالانه',
            'operator_cleaning_sop' => 'دستورالعمل تمیزکاری اپراتوری',
            'operator_lubrication_sop' => 'دستورالعمل روغنکاری اپراتوری',
            'operator_inspection_sop' => 'دستورالعمل بازرسی اپراتوری',
            'maintenance_sop' => 'دستورالعمل‌های نگهداری و تعمیرات',
            'other' => 'غیره',
        ][$type] ?? $type;
    }
}
