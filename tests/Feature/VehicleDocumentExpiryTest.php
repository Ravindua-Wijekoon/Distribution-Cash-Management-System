<?php

namespace Tests\Feature;

use App\Livewire\MasterData\Vehicles as VehiclesIndex;
use App\Models\User;
use App\Models\Vehicle;
use App\Services\AnalyticsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\TestCase;

class VehicleDocumentExpiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-08-24');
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

    private function viewer(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('viewer');

        return $u;
    }

    public function test_creating_a_vehicle_with_expiry_dates_persists_and_casts_them(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(VehiclesIndex::class)
            ->call('create')
            ->set('registration_no', 'WP-CAB-1234')
            ->set('revenue_licence_expiry_date', '2026-09-01')
            ->set('insurance_expiry_date', '2026-10-15')
            ->call('attemptSave')
            ->assertHasNoErrors();

        $vehicle = Vehicle::firstOrFail();
        $this->assertEquals('2026-09-01', $vehicle->revenue_licence_expiry_date->toDateString());
        $this->assertEquals('2026-10-15', $vehicle->insurance_expiry_date->toDateString());
    }

    public function test_expiry_dates_are_optional(): void
    {
        $admin = $this->admin();

        Livewire::actingAs($admin)->test(VehiclesIndex::class)
            ->call('create')
            ->set('registration_no', 'WP-CAB-5678')
            ->call('attemptSave')
            ->assertHasNoErrors();

        $vehicle = Vehicle::firstOrFail();
        $this->assertNull($vehicle->revenue_licence_expiry_date);
        $this->assertNull($vehicle->insurance_expiry_date);
    }

    public function test_editing_a_vehicle_updates_expiry_dates_and_rejects_an_invalid_date(): void
    {
        $admin = $this->admin();
        $vehicle = Vehicle::create(['registration_no' => 'WP-CAB-1234', 'revenue_licence_expiry_date' => '2026-09-01']);

        Livewire::actingAs($admin)->test(VehiclesIndex::class)
            ->call('edit', $vehicle->id)
            ->assertSet('revenue_licence_expiry_date', '2026-09-01')
            ->set('insurance_expiry_date', 'not-a-date')
            ->call('save')
            ->assertHasErrors(['insurance_expiry_date' => 'date']);

        $this->assertNull($vehicle->fresh()->insurance_expiry_date);
    }

    public function test_vehicles_with_expiring_documents_flags_expired_and_due_soon_but_not_further_out(): void
    {
        // Already expired.
        $expired = Vehicle::create(['registration_no' => 'EXP-001', 'revenue_licence_expiry_date' => '2026-08-01']);
        // Due within 30 days.
        $dueSoon = Vehicle::create(['registration_no' => 'DUE-001', 'insurance_expiry_date' => '2026-09-05']);
        // Due today exactly (boundary).
        $dueToday = Vehicle::create(['registration_no' => 'DUE-002', 'revenue_licence_expiry_date' => '2026-08-24']);
        // Well beyond the 30-day window.
        Vehicle::create(['registration_no' => 'OK-001', 'insurance_expiry_date' => '2026-12-01']);
        // No dates set at all.
        Vehicle::create(['registration_no' => 'NONE-001']);
        // Inactive vehicle with an expired licence — excluded, not currently in service.
        Vehicle::create(['registration_no' => 'INACTIVE-001', 'revenue_licence_expiry_date' => '2026-08-01', 'is_active' => false]);

        $result = (new AnalyticsService())->vehiclesWithExpiringDocuments();

        $this->assertSame(3, $result['count']);
        $regs = $result['rows']->pluck('registration_no')->all();
        $this->assertEqualsCanonicalizing(['EXP-001', 'DUE-001', 'DUE-002'], $regs);

        $expiredRow = $result['rows']->firstWhere('registration_no', 'EXP-001');
        $this->assertTrue($expiredRow->revenue_licence_expired);
        $this->assertTrue($expiredRow->revenue_licence_due);

        $dueSoonRow = $result['rows']->firstWhere('registration_no', 'DUE-001');
        $this->assertFalse($dueSoonRow->insurance_expired);
        $this->assertTrue($dueSoonRow->insurance_due);
    }

    public function test_vehicles_page_shows_expiry_warning_banner_and_documents_column(): void
    {
        $admin = $this->admin();
        Vehicle::create(['registration_no' => 'EXP-001', 'name' => 'Lorry A', 'revenue_licence_expiry_date' => '2026-08-01']);
        Vehicle::create(['registration_no' => 'OK-001', 'insurance_expiry_date' => '2026-12-01']);

        $this->actingAs($admin)->get('/vehicles')
            ->assertOk()
            ->assertSee('vehicle')
            ->assertSee('EXP-001')
            ->assertSee('Licence expired')
            ->assertSee('2026-08-01')
            ->assertSee('2026-12-01');
    }

    public function test_dashboard_shows_vehicle_expiry_banner_linking_to_vehicles_page_for_admin(): void
    {
        $admin = $this->admin();
        Vehicle::create(['registration_no' => 'EXP-001', 'revenue_licence_expiry_date' => '2026-08-01']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('1 vehicle')
            ->assertSee('expired, or expiring soon')
            ->assertSee(route('vehicles.index'), false);
    }

    /** A viewer can see the warning but has no "manage master data" permission, so no dead-end link to a page that would 403. */
    public function test_dashboard_shows_vehicle_expiry_banner_without_a_link_for_a_viewer(): void
    {
        $viewer = $this->viewer();
        Vehicle::create(['registration_no' => 'EXP-001', 'revenue_licence_expiry_date' => '2026-08-01']);

        $this->actingAs($viewer)->get('/dashboard')
            ->assertOk()
            ->assertSee('1 vehicle')
            ->assertDontSee(route('vehicles.index'), false);
    }

    public function test_dashboard_hides_vehicle_expiry_banner_when_nothing_is_due(): void
    {
        $admin = $this->admin();
        Vehicle::create(['registration_no' => 'OK-001', 'insurance_expiry_date' => '2026-12-01']);

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertDontSee('expiring soon')
            ->assertDontSee('licence or insurance');
    }
}
