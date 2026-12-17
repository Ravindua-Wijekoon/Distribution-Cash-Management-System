<?php

namespace Tests\Feature;

use App\Enums\VehicleExpenseCategory;
use App\Livewire\VehicleExpenses\Index as VehicleExpensesIndex;
use App\Models\User;
use App\Models\Vehicle;
use App\Models\VehicleExpense;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleExpenseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Fixture dates below sit in July 2026 — pin "today" so the page's default
        // date-range filter (start of month to today) doesn't drift with real time.
        Carbon::setTestNow('2026-07-20');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();

        parent::tearDown();
    }

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function officeClerk(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('office_clerk');

        return $u;
    }

    public function test_admin_can_record_a_vehicle_expense(): void
    {
        $admin = $this->admin();
        $vehicle = Vehicle::create(['registration_no' => 'WP-CAB-1234']);

        Livewire::actingAs($admin)->test(VehicleExpensesIndex::class)
            ->set('vehicle_id', $vehicle->id)
            ->set('category', 'fuel')
            ->set('amount', '5500')
            ->set('expense_date', '2026-07-18')
            ->set('notes', 'Full tank')
            ->call('recordExpense')
            ->assertHasNoErrors();

        $expense = VehicleExpense::firstOrFail();
        $this->assertEquals($vehicle->id, $expense->vehicle_id);
        $this->assertEquals(VehicleExpenseCategory::Fuel, $expense->category);
        $this->assertEquals(5500, (float) $expense->amount);
        $this->assertEquals($admin->id, $expense->recorded_by);
    }

    public function test_expense_requires_a_valid_vehicle_and_positive_amount(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(VehicleExpensesIndex::class)
            ->set('amount', '0')
            ->set('expense_date', '2026-07-18')
            ->call('recordExpense')
            ->assertHasErrors(['vehicle_id', 'amount']);

        $this->assertEquals(0, VehicleExpense::count());
    }

    public function test_office_clerk_cannot_access_vehicle_expenses_page(): void
    {
        $clerk = $this->officeClerk();

        $this->actingAs($clerk)->get('/vehicle-expenses')->assertForbidden();
    }

    public function test_filtering_by_vehicle_shows_only_its_expenses_and_total(): void
    {
        $admin = $this->admin();
        $vehicleA = Vehicle::create(['registration_no' => 'WP-CAB-1234']);
        $vehicleB = Vehicle::create(['registration_no' => 'WP-CAD-5678']);

        VehicleExpense::create(['vehicle_id' => $vehicleA->id, 'category' => 'fuel', 'amount' => 3000, 'expense_date' => '2026-07-01']);
        VehicleExpense::create(['vehicle_id' => $vehicleA->id, 'category' => 'repair', 'amount' => 2000, 'expense_date' => '2026-07-05']);
        VehicleExpense::create(['vehicle_id' => $vehicleB->id, 'category' => 'fuel', 'amount' => 9000, 'expense_date' => '2026-07-03']);

        $component = Livewire::actingAs($admin)->test(VehicleExpensesIndex::class)
            ->set('filter_vehicle_id', $vehicleA->id);

        $component->assertViewHas('filteredTotal', 5000.0);
        $component->assertViewHas('expenses', fn ($expenses) => $expenses->every(fn ($e) => $e->vehicle_id === $vehicleA->id) && $expenses->count() === 2);
    }

    public function test_editing_an_expense_via_the_save_button_requires_confirmation_first(): void
    {
        $admin = $this->admin();
        $vehicle = Vehicle::create(['registration_no' => 'WP-CAB-1234']);
        $expense = VehicleExpense::create([
            'vehicle_id' => $vehicle->id, 'category' => 'fuel', 'amount' => 5000, 'expense_date' => '2026-07-10',
        ]);

        $component = Livewire::actingAs($admin)->test(VehicleExpensesIndex::class)
            ->call('openEdit', $expense->id)
            ->set('edit_amount', '9000')
            ->call('confirmAction', 'updateExpense', [], 'Save changes to this expense?')
            ->assertSet('confirmingMethod', 'updateExpense');

        $this->assertEquals(5000, (float) $expense->fresh()->amount);

        $component->call('runConfirmedAction')->assertHasNoErrors();

        $this->assertEquals(9000, (float) $expense->fresh()->amount);
    }

    public function test_admin_can_edit_an_existing_expense(): void
    {
        $admin = $this->admin();
        $vehicleA = Vehicle::create(['registration_no' => 'WP-CAB-1234']);
        $vehicleB = Vehicle::create(['registration_no' => 'WP-CAD-5678']);
        $expense = VehicleExpense::create([
            'vehicle_id' => $vehicleA->id, 'category' => 'fuel', 'amount' => 5000,
            'expense_date' => '2026-07-10', 'notes' => 'Original note',
        ]);

        Livewire::actingAs($admin)->test(VehicleExpensesIndex::class)
            ->call('openEdit', $expense->id)
            ->assertSet('edit_vehicle_id', $vehicleA->id)
            ->assertSet('edit_category', 'fuel')
            ->set('edit_vehicle_id', $vehicleB->id)
            ->set('edit_category', 'repair')
            ->set('edit_amount', '7500')
            ->set('edit_expense_date', '2026-07-12')
            ->set('edit_notes', 'Corrected vehicle and category')
            ->call('updateExpense')
            ->assertHasNoErrors();

        $expense->refresh();
        $this->assertEquals($vehicleB->id, $expense->vehicle_id);
        $this->assertEquals(VehicleExpenseCategory::Repair, $expense->category);
        $this->assertEquals(7500, (float) $expense->amount);
        $this->assertEquals('2026-07-12', $expense->expense_date->toDateString());
        $this->assertEquals('Corrected vehicle and category', $expense->notes);
    }

    public function test_editing_an_expense_requires_a_valid_vehicle_and_positive_amount(): void
    {
        $admin = $this->admin();
        $vehicle = Vehicle::create(['registration_no' => 'WP-CAB-1234']);
        $expense = VehicleExpense::create([
            'vehicle_id' => $vehicle->id, 'category' => 'fuel', 'amount' => 5000, 'expense_date' => '2026-07-10',
        ]);

        Livewire::actingAs($admin)->test(VehicleExpensesIndex::class)
            ->call('openEdit', $expense->id)
            ->set('edit_amount', '0')
            ->call('updateExpense')
            ->assertHasErrors(['edit_amount']);

        $this->assertEquals(5000, (float) $expense->fresh()->amount);
    }

    public function test_vehicle_expenses_page_lists_recorded_expenses(): void
    {
        $admin = $this->admin();
        $vehicle = Vehicle::create(['registration_no' => 'WP-CAB-1234']);
        VehicleExpense::create([
            'vehicle_id' => $vehicle->id, 'category' => 'repair', 'amount' => 12000,
            'expense_date' => '2026-07-10', 'recorded_by' => $admin->id,
        ]);

        $this->actingAs($admin)->get('/vehicle-expenses')
            ->assertOk()
            ->assertSee('WP-CAB-1234')
            ->assertSee('12,000.00');
    }

    public function test_vehicle_expenses_by_vehicle_scopes_to_vehicle_and_date_range_with_category_breakdown(): void
    {
        $vehicleA = Vehicle::create(['registration_no' => 'WP-CAB-1234']);
        $vehicleB = Vehicle::create(['registration_no' => 'WP-CAD-5678']);

        VehicleExpense::create(['vehicle_id' => $vehicleA->id, 'category' => 'fuel', 'amount' => 3000, 'expense_date' => '2026-07-05']);
        VehicleExpense::create(['vehicle_id' => $vehicleA->id, 'category' => 'repair', 'amount' => 2000, 'expense_date' => '2026-07-10']);
        // Outside the date range — must not count toward vehicle A's total below.
        VehicleExpense::create(['vehicle_id' => $vehicleA->id, 'category' => 'fuel', 'amount' => 9999, 'expense_date' => '2026-06-01']);
        // Different vehicle — must not leak into vehicle A's row.
        VehicleExpense::create(['vehicle_id' => $vehicleB->id, 'category' => 'fuel', 'amount' => 7000, 'expense_date' => '2026-07-05']);

        $analytics = new \App\Services\AnalyticsService();

        $all = $analytics->vehicleExpensesByVehicle(['from' => '2026-07-01', 'to' => '2026-07-31']);
        $this->assertCount(2, $all);

        $rowA = $all->firstWhere(fn ($r) => $r->vehicle?->id === $vehicleA->id);
        $this->assertEquals(2, $rowA->expense_count);
        $this->assertEquals(5000, $rowA->total);
        $this->assertEquals(3000, $rowA->by_category['fuel']);
        $this->assertEquals(2000, $rowA->by_category['repair']);
        $this->assertEquals(0, $rowA->by_category['maintenance']);

        $scoped = $analytics->vehicleExpensesByVehicle(['vehicle_id' => $vehicleA->id, 'from' => '2026-07-01', 'to' => '2026-07-31']);
        $this->assertCount(1, $scoped);
        $this->assertEquals(5000, $scoped->first()->total);
    }
}
