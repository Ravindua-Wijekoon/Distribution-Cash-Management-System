<?php

namespace Tests\Feature;

use App\Enums\ChequeStatus;
use App\Livewire\BouncedCheques\Index as BouncedChequesIndex;
use App\Livewire\Cheques\Index as ChequesIndex;
use App\Livewire\CreditPayments\Index as CreditPaymentsIndex;
use App\Livewire\Purchases\Index as PurchasesIndex;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\ChequeDetail;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\CreditPaymentService;
use App\Services\PaymentReconciler;
use App\Services\PurchasePaymentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * The custom confirm-modal (ConfirmsAction trait) replaced wire:confirm on
 * every cheque status button. Two of the four target components
 * (Cheques::markDeposited, BouncedCheques::markSettlementCleared) rely on
 * Livewire auto-injecting a service parameter — that only happens when
 * Livewire itself dispatches the call, so ConfirmsAction has to replicate it
 * via reflection. These tests exercise the full confirmAction() →
 * runConfirmedAction() path (not the target method directly) to prove that
 * indirection actually works, especially for the injected-service cases.
 */
class ConfirmActionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    public function test_confirming_a_purchase_cheque_as_bounced_reopens_the_purchase(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $purchase = \App\Models\Purchase::create([
            'dealership_id' => $dealership->id, 'method' => 'credit', 'amount' => 8000, 'purchased_on' => '2026-07-01',
        ]);
        $payment = (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cheque', [
            'cheque_number' => '100001', 'bank_name' => 'BOC', 'claim_date' => '2026-07-06',
        ]);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('confirmAction', 'markChequeBounced', [$payment->chequeDetail->id], 'Mark bounced?', 'danger')
            ->assertSet('confirmingMethod', 'markChequeBounced')
            ->call('runConfirmedAction')
            ->assertSet('confirmingMethod', null);

        $this->assertEquals(ChequeStatus::Bounced, $payment->chequeDetail->fresh()->status);
        $this->assertSame('unpaid', $purchase->fresh()->payment_status);
    }

    public function test_confirming_a_credit_payment_cheque_as_bounced(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-01']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);
        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'credit_amount' => 4000]);
        $form->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $payment = (new CreditPaymentService())->pay($shop, $dealership->id, 4000, '2026-06-05', null, 'cheque', [
            'cheque_number' => '300003', 'bank_name' => 'Sampath', 'deposit_date' => '2026-06-06',
        ]);

        Livewire::actingAs($admin)->test(CreditPaymentsIndex::class)
            ->call('confirmAction', 'markChequeBounced', [$payment->chequeDetail->id], 'Mark bounced?', 'danger')
            ->call('runConfirmedAction');

        $this->assertEquals(ChequeStatus::Bounced, $payment->chequeDetail->fresh()->status);
    }

    /** markDeposited(string $rowKey, BouncedChequeSettlementService $service) — the service param must still resolve through confirmAction(). */
    public function test_confirming_a_bill_cheque_as_deposited_still_resolves_the_injected_service(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-05-28']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);
        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 4000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-10']],
        ]);
        $cheque = ChequeDetail::firstOrFail();

        Livewire::actingAs($admin)->test(ChequesIndex::class)
            ->call('confirmAction', 'markDeposited', ['bill-'.$cheque->id], 'Mark deposited?')
            ->call('runConfirmedAction');

        $this->assertEquals(ChequeStatus::Deposited, $cheque->fresh()->status);
    }

    /** markSettlementCleared(int $id, BouncedChequeSettlementService $service) — same injected-service case, via the settlement path. */
    public function test_confirming_a_settlement_cheque_as_cleared_still_resolves_the_injected_service(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-01']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);
        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 4000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-05']],
        ]);
        $form->update(['status' => \App\Enums\CashFormStatus::Closed]);
        $cheque = ChequeDetail::firstOrFail();
        $cheque->update(['status' => ChequeStatus::Bounced]);

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'bill-'.$cheque->id)
            ->set('amount', '4000')
            ->set('paid_on', '2026-06-10')
            ->set('method', 'cheque')
            ->set('cheque_number', '900001')
            ->set('bank_name', 'BOC')
            ->set('deposit_date', '2026-06-12')
            ->call('submitSettle')
            ->assertHasNoErrors();

        $settlementChequeId = \App\Models\BouncedChequeSettlementChequeDetail::firstOrFail()->id;

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('confirmAction', 'markSettlementCleared', [$settlementChequeId], 'Mark cleared?')
            ->call('runConfirmedAction');

        $this->assertEquals(ChequeStatus::Cleared, \App\Models\BouncedChequeSettlementChequeDetail::find($settlementChequeId)->status);
    }
}
