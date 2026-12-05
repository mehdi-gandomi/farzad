<?php

use App\Filament\Automation\Resources\Letters\AutomationLetterResource;
use App\Filament\HumanResources\Resources\Attendance\AttendanceDeviceResource;
use App\Filament\Maintenance\Resources\Equipment\EquipmentResource;
use App\Filament\Maintenance\Resources\Equipment\Pages\EditEquipment;
use App\Filament\Maintenance\Resources\Equipment\RelationManagers\EquipmentDocumentsRelationManager;
use App\Filament\Maintenance\Resources\Equipment\RelationManagers\EquipmentWorkHistoryRelationManager;
use App\Filament\Maintenance\Resources\EquipmentMeters\Pages\ViewEquipmentMeter;
use App\Filament\Maintenance\Resources\EquipmentMeters\RelationManagers\ReadingsRelationManager;
use App\Filament\Maintenance\Resources\WorkOrder\Pages\EditWorkOrder;
use App\Filament\Maintenance\Resources\WorkOrder\RelationManagers\PartRequestsRelationManager;
use App\Models\EquipmentDocument;
use App\Models\Factory;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkRequest;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the technical archive renders a Persian creation button, empty state and validation', function () {
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $equipment = $factory->equipment()->create(['name' => 'پرس خط یک']);
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $this->actingAs($user);
    $this->get(EquipmentResource::getUrl('edit', ['record' => $equipment], panel: 'maintenance', tenant: $factory))
        ->assertOk()->assertSee('آرشیو فنی');

    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);
    $archive = Livewire::test(EquipmentDocumentsRelationManager::class, ['ownerRecord' => $equipment, 'pageClass' => EditEquipment::class])
        ->assertSee('ایجاد مدرک فنی')
        ->assertSee('هیچ مدرک فنی ثبت نشده است.')
        ->assertSee('برای شروع، یک مدرک فنی اضافه کنید.')
        ->assertDontSee('equipment document')
        ->callTableAction('create')
        ->assertHasTableActionErrors(['title' => 'required', 'document_type' => 'required']);
    expect($archive->errors()->all())->toContain('وارد کردن «عنوان» الزامی است.')
        ->and(EquipmentDocument::documentTypeLabel('datasheet'))->toBe('شناسنامهٔ دستگاه');
    $archive->set('tableSearch', 'پرس‌وجوی آزمایشی');
    $table = $archive->instance()->getTable();
    expect($table->getEmptyStateHeading())->toBe('مدرک فنی مطابق جست‌وجو پیدا نشد.')
        ->and($table->getEmptyStateDescription())->toBeNull();

    app()->setLocale('en');
    Livewire::test(EquipmentDocumentsRelationManager::class, ['ownerRecord' => $equipment, 'pageClass' => EditEquipment::class])
        ->assertSee('New technical document')
        ->assertSee('No technical documents have been added.')
        ->assertSee('Add a technical document to get started.')
        ->assertDontSee('هیچ مدرک فنی ثبت نشده است.');

    $equipment->documents()->create(['title' => 'شناسنامهٔ پرس', 'document_type' => 'datasheet', 'status' => 'available']);
    app()->setLocale('fa');
    Livewire::test(EquipmentDocumentsRelationManager::class, ['ownerRecord' => $equipment, 'pageClass' => EditEquipment::class])
        ->assertSee('شناسنامهٔ پرس')
        ->assertSee('شناسنامهٔ دستگاه');
});

test('other maintenance child tables use Persian domain terms in their empty states', function () {
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $equipment = $factory->equipment()->create(['name' => 'کوره خط یک']);
    $meter = $factory->equipmentMeters()->create(['equipment_id' => $equipment->id, 'name' => 'ساعت کارکرد کوره', 'unit' => 'ساعت']);
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $request = WorkRequest::create(['factory_id' => $factory->id, 'requested_by' => $user->id]);
    $order = WorkOrder::create(['work_request_id' => $request->id]);
    $this->actingAs($user);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    Livewire::test(EquipmentWorkHistoryRelationManager::class, ['ownerRecord' => $equipment, 'pageClass' => EditEquipment::class])
        ->assertSee('برای این تجهیز هنوز سابقهٔ تعمیر ثبت نشده است.')->assertDontSee('work requests');
    Livewire::test(ReadingsRelationManager::class, ['ownerRecord' => $meter, 'pageClass' => ViewEquipmentMeter::class])
        ->assertSee('هنوز هیچ قرائتی برای این شمارنده ثبت نشده است.')->assertDontSee('equipment meter readings');
    Livewire::test(PartRequestsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => EditWorkOrder::class])
        ->assertSee('هنوز درخواست قطعه‌ای برای این دستورکار ثبت نشده است.')->assertDontSee('part requests');
});

test('shared component strings and validation localize without changing the English locale option', function () {
    $factory = Factory::where('slug', Factory::DEFAULT_SLUG)->sole();
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate('super_admin', 'web'));
    $user->factoryPanelAccesses()->create([
        'factory_id' => $factory->id, 'panel_id' => 'automation',
        'role_id' => Role::findOrCreate('automation_manager', 'web')->id,
    ]);
    $hr = Role::findOrCreate('hr_manager', 'web');
    $hr->givePermissionTo(Permission::findOrCreate('manage_hr', 'web'));
    $user->factoryPanelAccesses()->create(['factory_id' => $factory->id, 'panel_id' => 'hr', 'role_id' => $hr->id]);
    $this->actingAs($user);
    $this->get(AutomationLetterResource::getUrl('index', panel: 'automation', tenant: $factory))
        ->assertOk()->assertSee('پیش‌نویس جدید')->assertSee('فیلتر رکوردها');
    $this->get(AttendanceDeviceResource::getUrl('index', panel: 'hr', tenant: $factory))
        ->assertOk()->assertSee('دستگاه‌های حضور و غیاب');

    $this->postJson(route('interface.locale'), ['locale' => 'XX'])
        ->assertUnprocessable()->assertJsonValidationErrors(['locale' => 'مقدار انتخاب‌شده برای «زبان رابط» معتبر نیست.']);
    expect(__('filament-forms::components.file_upload.actions.download.label'))->toBe('دریافت فایل')
        ->and(__('filament-forms::components.select.actions.clear.label'))->toBe('پاک کردن انتخاب');
    app()->setLocale('en');
    expect(__('filament-forms::components.file_upload.actions.download.label'))->toBe('Download')
        ->and(Validator::make([], ['name' => 'required'])->errors()->first('name'))->toBe('The name field is required.');
});
