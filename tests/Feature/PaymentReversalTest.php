<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
use App\Enums\ChequeStatus;
use App\Livewire\BouncedCheques\Index as BouncedChequesIndex;
use App\Livewire\CreditPayments\Index as CreditPaymentsIndex;
use App\Livewire\Purchases\Index as PurchasesIndex;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\Dealership;
use App\Models\Purchase;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\CreditPaymentService;
use App\Services\PaymentReconciler;
use App\Services\PurchasePaymentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class PaymentReversalTest extends TestCase
{
    use RefreshDatabase;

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

    private function creditScenario(): array
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-01']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);
        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'credit_amount' => 4000]);
        $form->update(['status' => CashFormStatus::Closed]);

        return compact('dealership', 'route', 'shop');
    }

    public function test_reversing_a_credit_payment_restores_the_outstanding_balance(): void
    {
        $ctx = $this->creditScenario();
        $service = new CreditPaymentService();

        $this->assertEquals(4000, $service->outstandingBalance($ctx['shop'], $ctx['dealership']->id));

        $payment = $service->pay($ctx['shop'], $ctx['dealership']->id, 4000, '2026-06-05');
        $this->assertEquals(0, $service->outstandingBalance($ctx['shop'], $ctx['dealership']->id));

        $service->reverse($payment, 'Recorded against the wrong shop');

        $this->assertEquals(4000, $service->outstandingBalance($ctx['shop'], $ctx['dealership']->id));
        $this->assertNotNull($payment->fresh()->reversed_at);
    }

    public function test_cannot_reverse_a_credit_payment_twice(): void
    {
        $ctx = $this->creditScenario();
        $service = new CreditPaymentService();
        $payment = $service->pay($ctx['shop'], $ctx['dealership']->id, 4000, '2026-06-05');
        $service->reverse($payment, 'first reversal');

        $this->expectException(RuntimeException::class);
        $service->reverse($payment->fresh(), 'second reversal');
    }

    public function test_cannot_reverse_a_credit_payment_whose_cheque_has_settlement_history(): void
    {
        $admin = $this->admin();
        $ctx = $this->creditScenario();
        $service = new CreditPaymentService();

        $payment = $service->pay($ctx['shop'], $ctx['dealership']->id, 4000, '2026-06-05', null, 'cheque', [
            'cheque_number' => '300003', 'bank_name' => 'Sampath', 'deposit_date' => '2026-06-06',
        ]);
        $payment->chequeDetail->update(['status' => ChequeStatus::Bounced]);

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'credit-'.$payment->chequeDetail->id)
            ->set('amount', '4000')
            ->set('paid_on', '2026-06-10')
            ->call('submitSettle')
            ->assertHasNoErrors();

        $this->expectException(RuntimeException::class);
        $service->reverse($payment->fresh(), 'trying anyway');
    }

    public function test_only_admin_can_reverse_a_credit_payment(): void
    {
        $clerk = $this->officeClerk();
        $ctx = $this->creditScenario();
        $payment = (new CreditPaymentService())->pay($ctx['shop'], $ctx['dealership']->id, 4000, '2026-06-05');

        Livewire::actingAs($clerk)->test(CreditPaymentsIndex::class)
            ->call('openReverse', $payment->id)
            ->assertForbidden();
    }

    public function test_admin_can_reverse_a_credit_payment_with_a_reason(): void
    {
        $admin = $this->admin();
        $ctx = $this->creditScenario();
        $payment = (new CreditPaymentService())->pay($ctx['shop'], $ctx['dealership']->id, 4000, '2026-06-05');

        Livewire::actingAs($admin)->test(CreditPaymentsIndex::class)
            ->call('openReverse', $payment->id)
            ->call('submitReverse')
            ->assertHasErrors('reversal_reason');

        Livewire::actingAs($admin)->test(CreditPaymentsIndex::class)
            ->call('openReverse', $payment->id)
            ->set('reversal_reason', 'Wrong shop')
            ->call('submitReverse')
            ->assertHasNoErrors();

        $this->assertNotNull($payment->fresh()->reversed_at);
        $this->assertSame($admin->id, $payment->fresh()->reversed_by);
    }

    private function purchase(Dealership $dealership): Purchase
    {
        return Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);
    }

    public function test_reversing_a_purchase_payment_reopens_the_purchase(): void
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $purchase = $this->purchase($dealership);
        $service = new PurchasePaymentService();

        $payment = $service->pay($purchase, 8000, '2026-07-05', null, 'cash');
        $this->assertSame('paid', $purchase->fresh()->payment_status);

        $service->reverse($payment, 'Bank returned the funds');

        $this->assertSame('unpaid', $purchase->fresh()->payment_status);
        $this->assertNotNull($payment->fresh()->reversed_at);
    }

    public function test_cannot_reverse_an_already_reversed_purchase_payment(): void
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $purchase = $this->purchase($dealership);
        $service = new PurchasePaymentService();
        $payment = $service->pay($purchase, 8000, '2026-07-05', null, 'cash');
        $service->reverse($payment, 'first');

        $this->expectException(RuntimeException::class);
        $service->reverse($payment->fresh(), 'second');
    }

    public function test_cash_purchase_can_be_reversed_but_not_edited_or_deleted(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->set('dealership_id', $dealership->id)
            ->set('method', 'cash')
            ->set('amount', '5000')
            ->set('purchased_on', '2026-07-01')
            ->call('recordPurchase');

        $purchase = Purchase::firstOrFail();

        // No edit/delete for a purchase that already has payment history — cash is paid on the spot.
        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('openEdit', $purchase->id)
            ->assertSet('editingId', null);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('confirmDelete', $purchase->id)
            ->call('deleteConfirmed');
        $this->assertNotNull(Purchase::find($purchase->id));

        // Reverse works, and — unlike a credit purchase — doesn't need a new "unpaid" state to return to.
        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('openReverse', $purchase->payment->id)
            ->set('reversal_reason', 'Recorded twice by mistake')
            ->call('submitReverse')
            ->assertHasNoErrors();

        $this->assertSame('paid', $purchase->fresh()->payment_status);
        $this->assertNotNull($purchase->fresh()->payment->reversed_at);
    }

    public function test_editing_a_purchase_via_the_save_button_requires_confirmation_first(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $purchase = $this->purchase($dealership);

        $component = Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('openEdit', $purchase->id)
            ->set('edit_dealership_id', $dealership->id)
            ->set('edit_method', 'credit')
            ->set('edit_amount', '9000')
            ->set('edit_purchased_on', '2026-07-02')
            ->call('confirmAction', 'updatePurchase', [], 'Save changes to this purchase?')
            ->assertSet('confirmingMethod', 'updatePurchase');

        $this->assertEquals(8000, $purchase->fresh()->amount);

        $component->call('runConfirmedAction')->assertHasNoErrors();

        $this->assertEquals(9000, $purchase->fresh()->amount);
    }

    public function test_purchase_with_no_payment_history_can_be_edited_and_deleted(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $purchase = $this->purchase($dealership);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('openEdit', $purchase->id)
            ->set('edit_dealership_id', $dealership->id)
            ->set('edit_method', 'credit')
            ->set('edit_amount', '9000')
            ->set('edit_purchased_on', '2026-07-02')
            ->call('updatePurchase')
            ->assertHasNoErrors();

        $this->assertEquals(9000, $purchase->fresh()->amount);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('confirmDelete', $purchase->id)
            ->call('deleteConfirmed');

        $this->assertNull(Purchase::find($purchase->id));
    }

    public function test_purchase_with_payment_history_cannot_be_edited_or_deleted(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $purchase = $this->purchase($dealership);
        (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cash');
        $purchase->update(['payment_status' => 'unpaid']); // simulate a bounce, still has payment history

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('openEdit', $purchase->id)
            ->assertSet('editingId', null);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('confirmDelete', $purchase->id)
            ->call('deleteConfirmed');

        // Still present — delete was refused because payment history exists.
        $this->assertNotNull(Purchase::find($purchase->id));
    }

    public function test_only_admin_can_reverse_a_purchase_payment(): void
    {
        $clerk = $this->officeClerk();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $purchase = $this->purchase($dealership);
        $payment = (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cash');

        Livewire::actingAs($clerk)->test(PurchasesIndex::class)
            ->call('openReverse', $payment->id)
            ->assertForbidden();
    }
}
