<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CmmsRolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // پاک کردن cache مجوزها
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'create_work_request',   // ثبت درخواست تعمیر — همه نقش‌ها
            'review_work_request',   // بررسی درخواست — مسئول بخش، برنامه‌ریز، ادمین
            'close_work_request',    // بستن درخواست
            'create_part_request',   // درخواست قطعه — فقط مسئول بخش مربوطه
            'defer_work_order',      // موکول کردن دستور کار به شیفت بعد
            'manage_pm_schedules',   // مدیریت برنامه‌های PM
            'manage_equipment_families', // مدیریت خانواده تجهیزات
            'manage_shifts',         // مدیریت شیفت‌ها
            'manage_sections',       // مدیریت بخش‌ها
            'view_kpi_dashboard',    // مشاهده داشبورد KPI
            'manage_inventory',
            'view_maintenance_costs',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // ─── نقش‌ها ────────────────────────────────────────────────────────

        /** هر کارمند کارخانه — فقط ثبت درخواست */
        $reporter = Role::firstOrCreate(['name' => 'reporter', 'guard_name' => 'web']);
        $reporter->syncPermissions(['create_work_request']);

        /** مسئول بخش — بررسی، بستن، درخواست قطعه، موکول کردن */
        $sectionManager = Role::firstOrCreate(['name' => 'section_manager', 'guard_name' => 'web']);
        $sectionManager->syncPermissions([
            'create_work_request',
            'review_work_request',
            'close_work_request',
            'create_part_request',
            'defer_work_order',
        ]);

        /** برنامه‌ریز نت — مدیریت PM، مشاهده KPI */
        $planner = Role::firstOrCreate(['name' => 'maintenance_planner', 'guard_name' => 'web']);
        $planner->syncPermissions([
            'create_work_request',
            'review_work_request',
            'close_work_request',
            'create_part_request',
            'defer_work_order',
            'manage_pm_schedules',
            'view_kpi_dashboard',
        ]);

        /** ادمین نت — دسترسی کامل */
        $admin = Role::firstOrCreate(['name' => 'maintenance_admin', 'guard_name' => 'web']);
        $admin->syncPermissions($permissions);

        $this->call(MaintenanceExpansionPermissionsSeeder::class);

        $this->command->info('✅ نقش‌ها و مجوزهای CMMS ایجاد شدند.');
    }
}
