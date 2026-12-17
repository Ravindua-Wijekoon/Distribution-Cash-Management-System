<?php

namespace Tests\Feature;

use App\Models\Dealership;
use App\Models\DistributionExpense;
use App\Models\DistributionExpenseType;
use App\Models\TaxPayment;
use App\Models\TaxType;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardChartsTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    public function test_dashboard_shows_distribution_expenses_and_tax_paid_by_type(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);

        $fuel = DistributionExpenseType::create(['name' => 'Fuel']);
        $tolls = DistributionExpenseType::create(['name' => 'Tolls']);
        DistributionExpense::create([
            'dealership_id' => $dealership->id, 'distribution_expense_type_id' => $fuel->id,
            'amount' => 4000, 'expense_date' => now()->toDateString(),
        ]);
        DistributionExpense::create([
            'dealership_id' => $dealership->id, 'distribution_expense_type_id' => $tolls->id,
            'amount' => 1000, 'expense_date' => now()->toDateString(),
        ]);

        $vat = TaxType::firstOrCreate(['name' => 'VAT']);
        TaxPayment::create(['tax_type_id' => $vat->id, 'amount' => 2500, 'payment_date' => now()->toDateString()]);

        $response = $this->actingAs($admin)->get('/dashboard');

        $response->assertOk();
        $response->assertSee('Distribution expenses by type');
        $response->assertSee('Tax paid by type');
        $response->assertSee('Fuel');
        $response->assertSee('Tolls');
        $response->assertSee('VAT');
    }

    public function test_dashboard_charts_render_with_no_expense_or_tax_data(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('Distribution expenses by type')
            ->assertSee('Tax paid by type')
            ->assertSee('No data');
    }
}
