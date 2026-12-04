<?php

use App\Filament\Maintenance\Resources\WorkRequest\Pages\ListWorkRequests;
use App\Models\Factory;
use App\Models\Section;
use App\Models\User;
use App\Models\WorkOrder;
use App\Models\WorkRequest;
use App\Models\WorkRequestReview;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('only the assigned section manager can record a technical decision and replays are blocked', function (bool $confirmed) {
    $this->travelTo(now()->setDate(2026, 12, 4)->setTime(8, 30));
    $factory = Factory::where('slug', 'tile')->firstOrFail();
    $role = Role::findOrCreate('section_manager', 'web');
    $role->givePermissionTo(Permission::findOrCreate('review_work_request', 'web'));

    $manager = function (string $name) use ($factory, $role): User {
        $section = Section::create(['factory_id' => $factory->id, 'name' => $name]);
        $user = User::factory()->create(['section_id' => $section->id, 'name' => $name.' Manager']);
        $user->factoryPanelAccesses()->create([
            'factory_id' => $factory->id, 'panel_id' => 'maintenance', 'role_id' => $role->id,
        ]);
        $section->update(['manager_id' => $user->id]);

        return $user;
    };

    $owner = $manager('Mechanical');
    $outsider = $manager('Electrical');
    $request = WorkRequest::create([
        'factory_id' => $factory->id, 'reported_section_id' => $owner->section_id,
        'requested_by' => $outsider->id, 'description' => 'Press halted',
    ])->refresh();

    $this->actingAs($outsider);
    Filament::setCurrentPanel(Filament::getPanel('maintenance'));
    Filament::setTenant($factory);

    $data = $confirmed
        ? ['has_problem' => 1, 'technical_notes' => 'Bearing damage', 'root_cause' => 'Wear', 'work_priority' => 'normal']
        : ['has_problem' => 0, 'close_note' => 'No fault reproduced'];

    Livewire::test(ListWorkRequests::class)
        ->assertTableActionHidden('reviewWorkRequest', $request)
        ->call('mountAction', 'reviewWorkRequest', [], ['table' => true, 'recordKey' => (string) $request->getKey()])
        ->assertSet('mountedActions', []);
    expect(WorkRequestReview::count())->toBe(0);

    $this->actingAs($owner);
    Livewire::test(ListWorkRequests::class)
        ->callTableAction('reviewWorkRequest', $request, data: $data)
        ->assertHasNoTableActionErrors();

    $review = $request->technicalReview()->sole();
    expect($review->source_request_id)->toBe($request->id)
        ->and($review->section_id)->toBe($owner->section_id)
        ->and($review->reviewer_id)->toBe($owner->id)
        ->and($review->reviewer_name)->toBe($owner->name)
        ->and($review->reviewed_at->toDateTimeString())->toBe(now()->toDateTimeString())
        ->and($review->confirmed)->toBe($confirmed)
        ->and($review->reason)->toBe($confirmed ? 'Bearing damage' : 'No fault reproduced')
        ->and($request->refresh()->status)->toBe($confirmed ? 'reviewed' : 'closed_no_issue')
        ->and(WorkOrder::count())->toBe((int) $confirmed);

    // Reassigning the workflow status cannot authorize a second technical decision.
    $request->update(['status' => 'assigned']);
    Livewire::test(ListWorkRequests::class)
        ->assertTableActionHidden('reviewWorkRequest', $request)
        ->call('mountAction', 'reviewWorkRequest', [], ['table' => true, 'recordKey' => (string) $request->getKey()])
        ->assertSet('mountedActions', []);
    expect(WorkRequestReview::count())->toBe(1)
        ->and(WorkOrder::count())->toBe((int) $confirmed);

    $request->delete();
    expect($review->refresh()->work_request_id)->toBeNull()
        ->and($review->source_request_id)->toBe($request->id);
})->with([true, false]);
