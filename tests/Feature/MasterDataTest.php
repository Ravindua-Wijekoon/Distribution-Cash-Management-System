<?php

namespace Tests\Feature;

use App\Livewire\MasterData\Dealerships;
use App\Models\Dealership;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MasterDataTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function viewer(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('viewer');

        return $user;
    }

    public function test_admin_can_view_master_data_pages(): void
    {
        $admin = $this->admin();

        foreach (['/dealerships', '/routes', '/vehicles', '/shops'] as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_viewer_is_forbidden_from_master_data(): void
    {
        $viewer = $this->viewer();

        $this->actingAs($viewer)->get('/dealerships')->assertForbidden();
    }

    public function test_admin_can_create_a_dealership(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)
            ->test(Dealerships::class)
            ->call('create')
            ->assertSet('showForm', true)
            ->assertSee('New dealership')   // the form modal actually renders
            ->set('name', 'Manchee')
            ->set('code', 'MANCHEE')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('showForm', false);

        $this->assertDatabaseHas('dealerships', ['code' => 'MANCHEE', 'name' => 'Manchee']);
    }

    public function test_editing_a_dealership_requires_confirmation_before_saving(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE', 'is_active' => true, 'grace_period_days' => 7]);

        $component = Livewire::actingAs($admin)
            ->test(Dealerships::class)
            ->call('edit', $dealership)
            ->assertSet('editingId', $dealership->id)
            ->set('name', 'Manchee Renamed')
            ->call('attemptSave')
            ->assertSet('confirmingMethod', 'save')
            ->assertSee('Please confirm');

        // Not saved yet — still waiting on confirmation.
        $this->assertDatabaseHas('dealerships', ['id' => $dealership->id, 'name' => 'Manchee']);

        $component->call('runConfirmedAction')
            ->assertHasNoErrors()
            ->assertSet('confirmingMethod', null)
            ->assertSet('showForm', false);

        $this->assertDatabaseHas('dealerships', ['id' => $dealership->id, 'name' => 'Manchee Renamed']);
    }

    public function test_admin_soft_deletes_dealership_via_confirm_modal(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);

        Livewire::actingAs($admin)
            ->test(Dealerships::class)
            ->call('confirmDelete', $dealership->id)
            ->assertSet('confirmingDeleteId', $dealership->id)
            ->assertSee('Delete dealership')          // custom modal is shown
            ->call('deleteConfirmed')
            ->assertSet('confirmingDeleteId', null);

        $this->assertSoftDeleted('dealerships', ['id' => $dealership->id]);
    }

    public function test_dealership_code_must_be_unique(): void
    {
        $admin = $this->admin();
        Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);

        Livewire::actingAs($admin)
            ->test(Dealerships::class)
            ->call('create')
            ->set('name', 'Another')
            ->set('code', 'MANCHEE')
            ->call('save')
            ->assertHasErrors(['code']);
    }
}
