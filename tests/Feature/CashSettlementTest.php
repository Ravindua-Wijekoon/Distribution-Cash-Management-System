<?php

namespace Tests\Feature;

use App\Livewire\CashForms\Reconcile;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\PaymentReconciler;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CashSettlementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function formWithCash(): CashForm
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-05-28']);

        $reconciler = new PaymentReconciler();
        foreach ([1000, 2000] as $i => $amount) {
            $shop = Shop::create(['name' => "Shop $i"]);
            $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => $i + 1, 'bill_amount' => $amount]);
            $reconciler->reconcileLine($line, ['cancellation' => 'none', 'cash_amount' => (string) $amount]);
        }

        return $form->fresh();
    }

    public function test_hand_over_is_cash_minus_deposits_and_expenses(): void
    {
        $admin = $this->admin();
        $form = $this->formWithCash(); // total_cash = 3000

        $component = Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form]);

        // Add a deposit via its modal.
        $component->call('openDepositModal')->assertSet('showDepositModal', true)
            ->set('depositForm.amount', '500')
            ->set('depositForm.bank', 'BOC')
            ->set('depositForm.reference', 'DEP-99')
            ->call('saveDeposit')
            ->assertHasNoErrors()
            ->assertSet('showDepositModal', false);

        // Add an expense via its modal.
        $component->call('openExpenseModal')->assertSet('showExpenseModal', true)
            ->set('expenseForm.description', 'Fuel')
            ->set('expenseForm.amount', '200')
            ->call('saveExpense')
            ->assertHasNoErrors();

        $component->assertSet('depositsTotal', 500.0)
            ->assertSet('expensesTotal', 200.0)
            ->assertSet('cashToHandOver', 2300.0); // 3000 - 500 - 200

        $this->assertDatabaseHas('cash_form_deposits', ['cash_form_id' => $form->id, 'amount' => 500.00, 'bank' => 'BOC', 'reference' => 'DEP-99']);
        $this->assertDatabaseHas('cash_form_expenses', ['cash_form_id' => $form->id, 'description' => 'Fuel', 'amount' => 200.00]);
    }

    public function test_deposit_requires_amount_and_bank(): void
    {
        $admin = $this->admin();
        $form = $this->formWithCash();

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('openDepositModal')        // empty amount + bank
            ->call('saveDeposit')
            ->assertHasErrors(['depositForm.amount', 'depositForm.bank'])
            ->assertSet('showDepositModal', true); // stays open on error

        $this->assertDatabaseCount('cash_form_deposits', 0);
    }
}
