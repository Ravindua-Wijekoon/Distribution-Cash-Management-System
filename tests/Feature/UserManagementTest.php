<?php

namespace Tests\Feature;

use App\Livewire\Users\Index;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_admin_can_create_a_user_with_a_role(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Index::class)
            ->call('create')
            ->set('name', 'New Clerk')
            ->set('email', 'newclerk@kms.test')
            ->set('password', 'secret123')
            ->set('role', 'office_clerk')
            ->call('save')
            ->assertHasNoErrors();

        $user = User::where('email', 'newclerk@kms.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('office_clerk'));
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_editing_a_user_requires_confirmation_before_saving(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create(['name' => 'Original Name']);
        $target->assignRole('viewer');

        $component = Livewire::actingAs($admin)->test(Index::class)
            ->call('edit', $target)
            ->assertSet('editingId', $target->id)
            ->set('name', 'Renamed User')
            ->call('attemptSave')
            ->assertSet('confirmingMethod', 'save');

        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Original Name']);

        $component->call('runConfirmedAction')
            ->assertHasNoErrors()
            ->assertSet('confirmingMethod', null);

        $this->assertDatabaseHas('users', ['id' => $target->id, 'name' => 'Renamed User']);
    }

    public function test_non_admin_cannot_access_users_page(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $clerk = User::factory()->create();
        $clerk->assignRole('office_clerk');

        $this->actingAs($clerk)->get('/users')->assertForbidden();
    }

    public function test_admin_can_soft_delete_another_user(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create();
        $target->assignRole('viewer');

        Livewire::actingAs($admin)->test(Index::class)
            ->call('confirmDelete', $target->id)
            ->assertSet('confirmingDeleteId', $target->id)
            ->call('deleteConfirmed')
            ->assertSet('confirmingDeleteId', null);

        $this->assertSoftDeleted('users', ['id' => $target->id]);
    }

    public function test_admin_cannot_delete_self(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(Index::class)
            ->call('confirmDelete', $admin->id)
            ->call('deleteConfirmed');

        // Self-delete is blocked; the row is still present and not soft-deleted.
        $this->assertDatabaseHas('users', ['id' => $admin->id, 'deleted_at' => null]);
    }
}
