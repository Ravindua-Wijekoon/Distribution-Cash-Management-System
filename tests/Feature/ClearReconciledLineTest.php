<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
use App\Enums\LineStatus;
use App\Livewire\CashForms\Reconcile;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\CreditPayment;
use App\Models\CreditPaymentAllocation;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\PaymentReconciler;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ClearReconciledLineTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function makeForm(array $billAmounts): CashForm
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $form = CashForm::create([
            'dealership_id' => $dealership->id, 'route_id' => $route->id,
            'form_date' => '2026-05-28', 'status' => CashFormStatus::Issued,
        ]);

        foreach ($billAmounts as $i => $amount) {
            $shop = Shop::create(['name' => "Shop $i"]);
            CashFormLine::create([
                'cash_form_id' => $form->id, 'shop_id' => $shop->id,
                'line_no' => $i + 1, 'bill_amount' => $amount, 'status' => LineStatus::Pending,
            ]);
        }

        return $form->fresh('lines');
    }

    public function test_clearing_a_completed_line_resets_it_to_pending_and_removes_its_payments(): void
    {
        $admin = $this->admin();
        $form = $this->makeForm([1000, 2000]);
        $line = $form->lines[0];
        $other = $form->lines[1];

        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'cash_amount' => 1000]);
        (new PaymentReconciler())->reconcileLine($other, ['cancellation' => 'none', 'cash_amount' => 2000]);

        $this->assertEquals(CashFormStatus::Reconciled, $form->fresh()->status);
        $this->assertDatabaseCount('payments', 2);
        $this->assertDatabaseCount('shop_transactions', 2);

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('confirmClearLine', $line->id)
            ->assertSet('confirmingClearLineId', $line->id)
            ->assertSet('editingLineId', null)
            ->call('clearLine')
            ->assertHasNoErrors();

        $line->refresh();
        $this->assertEquals(LineStatus::Pending, $line->status);
        $this->assertEquals(0, (float) $line->cash_amount);
        $this->assertEquals(0, (float) $line->purchased_amount);
        $this->assertNull($line->reconciled_at);
        $this->assertSame(0, $line->payments()->count());
        $this->assertSame(0, $line->transactions()->count());

        // The other line's payment/ledger must be untouched.
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('shop_transactions', 1);

        // Form totals and status recompute to reflect the now-pending line.
        $form->refresh();
        $this->assertEquals(2000, (float) $form->total_cash);
        $this->assertEquals(CashFormStatus::PartiallyReconciled, $form->status);
    }

    public function test_clear_is_blocked_when_a_credit_payment_was_allocated_against_the_line(): void
    {
        $admin = $this->admin();
        $form = $this->makeForm([5000]);
        $line = $form->lines->first();

        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'credit_amount' => 5000]);
        $transaction = $line->fresh()->transactions()->firstOrFail();

        $creditPayment = CreditPayment::create([
            'shop_id' => $line->shop_id, 'amount' => 2000, 'paid_on' => '2026-06-01',
        ]);
        CreditPaymentAllocation::create([
            'credit_payment_id' => $creditPayment->id, 'shop_transaction_id' => $transaction->id, 'amount' => 2000,
        ]);

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('confirmClearLine', $line->id)
            ->call('clearLine');

        $line->refresh();
        $this->assertEquals(LineStatus::Completed, $line->status);
        $this->assertEquals(5000, (float) $line->credit_amount);
        $this->assertSame(1, $line->transactions()->count());
    }

    public function test_clear_button_only_shows_for_an_already_entered_line(): void
    {
        $admin = $this->admin();
        $form = $this->makeForm([1000, 2000]);
        $entered = $form->lines[0];
        $pending = $form->lines[1];

        (new PaymentReconciler())->reconcileLine($entered, ['cancellation' => 'none', 'cash_amount' => 1000]);

        $enteredView = Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('openLine', $entered->id);
        $enteredView->assertSee('Clear');

        $pendingView = Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('openLine', $pending->id);
        $pendingView->assertDontSee('Clear');
    }
}
