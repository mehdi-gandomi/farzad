<?php

use App\Models\AutomationLetter;
use App\Models\Employee;
use App\Models\EquipmentFamily;
use App\Models\Factory;
use App\Models\SparePart;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('the admin overview shows group totals and follows the existing factory selector', function () {
    config(['factories.enabled' => true]);
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $tile = Factory::where('slug', 'tile')->sole();
    $glaze = Factory::where('slug', 'glaze')->sole();
    $family = EquipmentFamily::create(['name' => 'Fixture family', 'code' => 'TEST']);
    $tileEquipment = $tile->equipment()->create(['name' => 'Equipment alpha', 'equipment_family_id' => $family->id]);
    $glazeEquipment = $glaze->equipment()->create(['name' => 'Equipment beta']);
    $glaze->equipment()->create(['name' => 'Equipment gamma']);

    foreach ([[$tile, $tileEquipment], [$glaze, $glazeEquipment]] as [$factory, $equipment]) {
        foreach (['pending', 'completed'] as $status) {
            $request = WorkRequest::create(['factory_id' => $factory->id, 'equipment_id' => $equipment->id, 'requested_by' => $admin->id]);
            WorkOrder::create(['work_request_id' => $request->id, 'status' => $status]);
        }
    }

    $plan = ['factory_id' => $tile->id, 'equipment_family_id' => $family->id, 'title' => 'Example', 'pm_level' => 'PM3', 'frequency_type' => 'weekly', 'frequency_value' => 1];
    $tileEquipment->pmSchedules()->create([...$plan, 'next_due_at' => now()->subDay()]);
    $tileEquipment->pmSchedules()->create([...$plan, 'next_due_at' => now()->addDay()]);

    SparePart::create(['factory_id' => $glaze->id, 'code' => 'BOLT', 'name' => 'Bolts', 'minimum_quantity' => 1]);
    SparePart::create(['factory_id' => $glaze->id, 'code' => 'SEAL', 'name' => 'Seals']);

    foreach ([
        [$tile, AutomationLetter::REGISTERED, 'internal', 'Unpublished detail alpha'],
        [$tile, AutomationLetter::REGISTERED, 'confidential', 'Confidential detail beta'],
        [$tile, AutomationLetter::DRAFT, 'internal', 'Draft detail gamma'],
        [$glaze, AutomationLetter::ARCHIVED, 'internal', 'Archived detail delta'],
    ] as [$factory, $status, $confidentiality, $subject]) {
        DB::table('automation_letters')->insert([
            'factory_id' => $factory->id, 'author_id' => $admin->id, 'direction' => 'internal',
            'status' => $status, 'confidentiality' => $confidentiality, 'subject' => $subject, 'body' => 'Private fixture body',
        ]);
    }

    $employee = Employee::create(['factory_id' => $tile->id, 'name' => 'Private employee alpha', 'personnel_number' => 'FIX-1']);
    Employee::create(['factory_id' => $tile->id, 'name' => 'Inactive employee beta', 'personnel_number' => 'FIX-2', 'is_active' => false]);
    foreach (['pending', 'approved'] as $status) {
        DB::table('leave_requests')->insert([
            'factory_id' => $tile->id, 'employee_id' => $employee->id, 'requested_by' => $admin->id,
            'status' => $status, 'starts_on' => today(), 'ends_on' => today(), 'kind' => 'sick', 'reason' => 'Private leave reason',
        ]);
    }

    $all = $this->actingAs($admin)->get('/admin')->assertOk()
        ->assertSee('data-report-scope="all"', false)->assertSee($tile->name)->assertSee($glaze->name);
    foreach (['equipment' => 3, 'backlog' => 2, 'due_pm' => 1, 'low_stock' => 1, 'open_letters' => 1, 'employees' => 1, 'leave_pending' => 1] as $metric => $count) {
        $all->assertSee("data-metric=\"{$metric}\">{$count}</dd>", false);
    }
    foreach (['Equipment alpha', 'Unpublished detail alpha', 'Confidential detail beta', 'Private fixture body', 'Private employee alpha', 'Private leave reason'] as $privateRedaction) {
        $all->assertDontSee($privateRedaction);
    }

    $this->post('/admin/active-factory/glaze')->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee('data-report-scope="factory"', false)
        ->assertSee(__('admin-overview.factory', ['name' => $glaze->name]))
        ->assertSee('data-metric="equipment">2</dd>', false)
        ->assertSee('data-metric="backlog">1</dd>', false)
        ->assertSee('data-metric="open_letters">0</dd>', false)
        ->assertSee('data-metric="leave_pending">0</dd>', false)
        ->assertDontSee(__('admin-overview.breakdown'));
    $this->get('/admin?scope=all')->assertOk()->assertSee('data-metric="equipment">3</dd>', false);
    $this->get('/admin?scope=factory')->assertOk()->assertSee('data-metric="equipment">2</dd>', false);
});

test('the overview ignores disabled panels and never includes other factories in single factory mode', function () {
    $admin = User::factory()->create();
    $admin->assignRole(Role::findOrCreate('super_admin', 'web'));
    $tile = Factory::where('slug', 'tile')->sole();
    $glaze = Factory::where('slug', 'glaze')->sole();
    $tile->equipment()->create(['name' => 'Default factory equipment']);
    $glaze->equipment()->create(['name' => 'Other factory equipment']);
    $glaze->update(['disabled_panels' => ['maintenance']]);

    $this->actingAs($admin)->get('/admin?scope=all')->assertOk()->assertSee('data-metric="equipment">1</dd>', false);
    $this->post('/admin/active-factory/glaze')->assertRedirect('/admin');
    $this->get('/admin?scope=factory')->assertOk()->assertSee('data-metric="equipment">—</dd>', false);

    config(['factories.enabled' => false]);
    $glaze->update(['disabled_panels' => []]);
    $this->get('/admin?scope=all')->assertOk()
        ->assertSee('data-report-scope="factory"', false)
        ->assertSee(__('admin-overview.factory', ['name' => $tile->name]))
        ->assertSee('data-metric="equipment">1</dd>', false)
        ->assertDontSee($glaze->name)->assertDontSee(__('admin-overview.all'));
    $this->post('/admin/active-factory/glaze')->assertNotFound();
});

test('a guest or a user with only a factory workspace role cannot read the admin report', function () {
    $this->get('/admin?scope=all')->assertRedirect('/admin/login');
    $user = User::factory()->create();
    $tile = Factory::where('slug', 'tile')->sole();
    $user->factoryPanelAccesses()->create([
        'factory_id' => $tile->id, 'panel_id' => 'maintenance',
        'role_id' => Role::findOrCreate('maintenance_admin', 'web')->id,
    ]);
    $this->actingAs($user)->get('/admin?scope=all')->assertForbidden();
    $this->get('/admin?scope=factory')->assertForbidden();
    $this->post('/admin/active-factory/glaze')->assertForbidden();
});
