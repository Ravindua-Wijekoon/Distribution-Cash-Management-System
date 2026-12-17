<?php

namespace Tests\Feature;

use App\Enums\ChequeStatus;
use App\Livewire\Purchases\Index as PurchasesIndex;
use App\Models\Dealership;
use App\Models\Purchase;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\PurchasePaymentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class PurchasePaymentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function dealership(): Dealership
    {
        return Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
    }

    public function test_cash_purchase_is_recorded_already_paid(): void
    {
        $admin = $this->admin();
        $dealership = $this->dealership();

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->set('dealership_id', $dealership->id)
            ->set('method', 'cash')
            ->set('amount', '5000')
            ->set('purchased_on', '2026-07-01')
            ->call('recordPurchase')
            ->assertHasNoErrors();

        $purchase = Purchase::firstOrFail();
        $this->assertSame('paid', $purchase->payment_status);
        $this->assertNotNull($purchase->payment);
        $this->assertSame('cash', $purchase->payment->method);
        $this->assertEquals(5000, $purchase->payment->amount);
    }

    public function test_cheque_purchase_is_recorded_paid_and_reopens_and_can_be_repaid_after_a_bounce(): void
    {
        $admin = $this->admin();
        $dealership = $this->dealership();

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->set('dealership_id', $dealership->id)
            ->set('method', 'cheque')
            ->set('amount', '6000')
            ->set('purchased_on', '2026-07-01')
            ->set('new_cheque_number', '100001')
            ->set('new_bank_name', 'BOC')
            ->set('new_claim_date', '2026-07-10')
            ->call('recordPurchase')
            ->assertHasNoErrors();

        $purchase = Purchase::firstOrFail();
        $this->assertSame('cheque', $purchase->method);
        $this->assertSame('paid', $purchase->payment_status);
        $this->assertSame('cheque', $purchase->payment->method);
        $this->assertEquals(ChequeStatus::Pending, $purchase->payment->chequeDetail->status);
        $this->assertSame('100001', $purchase->payment->chequeDetail->cheque_number);

        // The cheque bounces — the purchase reopens as unpaid, same as a bounced credit-settlement cheque.
        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('markChequeBounced', $purchase->payment->chequeDetail->id);

        $this->assertSame('unpaid', $purchase->fresh()->payment_status);

        // It can now be paid off via the ordinary Pay flow, which used to be credit-only.
        (new PurchasePaymentService())->pay($purchase->fresh(), 6000, '2026-07-15', null, 'cash');

        $this->assertSame('paid', $purchase->fresh()->payment_status);
        $this->assertSame(2, $purchase->payments()->count());
    }

    public function test_credit_purchase_starts_unpaid_and_cash_payment_settles_it(): void
    {
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);
        $this->assertSame('unpaid', $purchase->fresh()->payment_status);

        (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cash');

        $this->assertSame('paid', $purchase->fresh()->payment_status);
    }

    public function test_cheque_payment_creates_pending_cheque_detail_and_marks_purchase_paid(): void
    {
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);

        $payment = (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cheque', [
            'cheque_number' => '100001', 'bank_name' => 'BOC', 'claim_date' => '2026-07-06',
        ]);

        $this->assertSame('paid', $purchase->fresh()->payment_status);
        $this->assertEquals(ChequeStatus::Pending, $payment->chequeDetail->status);
    }

    public function test_cannot_pay_a_cash_purchase(): void
    {
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'cash',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
            'payment_status' => 'paid',
        ]);

        $this->expectException(RuntimeException::class);
        (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cash');
    }

    public function test_cannot_pay_an_already_paid_purchase(): void
    {
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);

        (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cash');

        $this->expectException(RuntimeException::class);
        (new PurchasePaymentService())->pay($purchase->fresh(), 8000, '2026-07-06', null, 'cash');
    }

    public function test_cheque_number_must_be_six_digits(): void
    {
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);

        $this->expectException(RuntimeException::class);
        (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cheque', [
            'cheque_number' => '123', 'bank_name' => 'BOC', 'claim_date' => '2026-07-06',
        ]);
    }

    public function test_marking_purchase_cheque_bounced_reopens_the_purchase(): void
    {
        $admin = $this->admin();
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);

        $payment = (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cheque', [
            'cheque_number' => '100001', 'bank_name' => 'BOC', 'claim_date' => '2026-07-06',
        ]);

        $this->assertSame('paid', $purchase->fresh()->payment_status);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('markChequeBounced', $payment->chequeDetail->id);

        $this->assertSame('unpaid', $purchase->fresh()->payment_status);
        $this->assertEquals(ChequeStatus::Bounced, $payment->chequeDetail->fresh()->status);
    }

    public function test_dashboard_flags_only_pending_purchase_cheques_claimable_within_two_days(): void
    {
        Carbon::setTestNow('2026-07-18');
        $dealership = $this->dealership();
        $service = new PurchasePaymentService();

        $dueSoon = Purchase::create(['dealership_id' => $dealership->id, 'method' => 'credit', 'amount' => 1000, 'purchased_on' => '2026-07-01']);
        $service->pay($dueSoon, 1000, '2026-07-18', null, 'cheque', ['cheque_number' => '100001', 'bank_name' => 'BOC', 'claim_date' => '2026-07-20']);

        $tooFar = Purchase::create(['dealership_id' => $dealership->id, 'method' => 'credit', 'amount' => 2000, 'purchased_on' => '2026-07-01']);
        $service->pay($tooFar, 2000, '2026-07-18', null, 'cheque', ['cheque_number' => '100002', 'bank_name' => 'BOC', 'claim_date' => '2026-07-21']);

        $alreadyCleared = Purchase::create(['dealership_id' => $dealership->id, 'method' => 'credit', 'amount' => 3000, 'purchased_on' => '2026-07-01']);
        $clearedPayment = $service->pay($alreadyCleared, 3000, '2026-07-18', null, 'cheque', ['cheque_number' => '100003', 'bank_name' => 'BOC', 'claim_date' => '2026-07-19']);
        $clearedPayment->chequeDetail->update(['status' => ChequeStatus::Cleared]);

        $result = (new AnalyticsService())->purchaseChequesDueSoon();

        $this->assertSame(1, $result['count']);
        $this->assertSame(1000.0, $result['total']);

        Carbon::setTestNow();
    }

    public function test_reversed_purchase_payment_drops_out_of_purchase_cheques_due_soon(): void
    {
        Carbon::setTestNow('2026-07-18');
        $dealership = $this->dealership();
        $service = new PurchasePaymentService();

        $purchase = Purchase::create(['dealership_id' => $dealership->id, 'method' => 'credit', 'amount' => 1000, 'purchased_on' => '2026-07-01']);
        $payment = $service->pay($purchase, 1000, '2026-07-18', null, 'cheque', ['cheque_number' => '100001', 'bank_name' => 'BOC', 'claim_date' => '2026-07-20']);

        $this->assertSame(1, (new AnalyticsService())->purchaseChequesDueSoon()['count']);

        $service->reverse($payment, 'Wrong dealership');

        $this->assertSame(0, (new AnalyticsService())->purchaseChequesDueSoon()['count']);

        Carbon::setTestNow();
    }

    public function test_purchase_page_renders_expandable_history_after_a_bounce_and_repay(): void
    {
        $admin = $this->admin();
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);

        $service = new PurchasePaymentService();
        $firstPayment = $service->pay($purchase, 8000, '2026-07-05', null, 'cheque', [
            'cheque_number' => '100001', 'bank_name' => 'BOC', 'claim_date' => '2026-07-06',
        ]);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('markChequeBounced', $firstPayment->chequeDetail->id);

        $service->pay($purchase->fresh(), 8000, '2026-07-10', null, 'cash');

        $this->assertSame(2, $purchase->payments()->count());

        $this->actingAs($admin)->get('/purchases')
            ->assertOk()
            ->assertSee('Payment history');
    }

    public function test_purchases_by_dealership_splits_paid_outstanding_and_reversed(): void
    {
        $dealership = $this->dealership();
        $other = Dealership::create(['name' => 'Other Co', 'code' => 'OTHERCO']);
        $service = new PurchasePaymentService();

        // Cash, paid on the spot — counts as "paid".
        $cash = Purchase::create(['dealership_id' => $dealership->id, 'method' => 'cash', 'amount' => 1000, 'purchased_on' => '2026-07-05', 'payment_status' => 'paid']);
        \App\Models\PurchasePayment::create(['purchase_id' => $cash->id, 'dealership_id' => $dealership->id, 'method' => 'cash', 'amount' => 1000, 'paid_on' => '2026-07-05']);

        // Cash, later reversed — should NOT count as "paid" anymore, but the purchase itself still counts toward the total.
        $cashReversed = Purchase::create(['dealership_id' => $dealership->id, 'method' => 'cash', 'amount' => 500, 'purchased_on' => '2026-07-06', 'payment_status' => 'paid']);
        $cashReversedPayment = \App\Models\PurchasePayment::create(['purchase_id' => $cashReversed->id, 'dealership_id' => $dealership->id, 'method' => 'cash', 'amount' => 500, 'paid_on' => '2026-07-06']);
        $service->reverse($cashReversedPayment, 'Recorded twice');

        // Credit, paid.
        $creditPaid = Purchase::create(['dealership_id' => $dealership->id, 'method' => 'credit', 'amount' => 2000, 'purchased_on' => '2026-07-07']);
        $service->pay($creditPaid, 2000, '2026-07-08', null, 'cash');

        // Credit, still outstanding.
        Purchase::create(['dealership_id' => $dealership->id, 'method' => 'credit', 'amount' => 3000, 'purchased_on' => '2026-07-09']);

        // Different dealership — must not leak into the first dealership's row.
        Purchase::create(['dealership_id' => $other->id, 'method' => 'credit', 'amount' => 9999, 'purchased_on' => '2026-07-09']);

        $summary = (new AnalyticsService())->purchasesByDealership(['from' => '2026-07-01', 'to' => '2026-07-31']);
        $row = $summary->firstWhere(fn ($r) => $r->dealership?->id === $dealership->id);

        $this->assertEquals(4, $row->purchase_count);
        $this->assertEquals(6500, $row->total); // 1000 + 500 + 2000 + 3000
        $this->assertEquals(3000, $row->paid); // 1000 cash + 2000 credit paid
        $this->assertEquals(3000, $row->outstanding); // the unpaid credit purchase
        $this->assertEquals(500, $row->reversed); // the reversed cash purchase
    }

    public function test_purchase_page_shows_history_for_a_bounced_cheque_not_yet_repaid(): void
    {
        $admin = $this->admin();
        $dealership = $this->dealership();
        $purchase = Purchase::create([
            'dealership_id' => $dealership->id,
            'method' => 'credit',
            'amount' => 8000,
            'purchased_on' => '2026-07-01',
        ]);

        $payment = (new PurchasePaymentService())->pay($purchase, 8000, '2026-07-05', null, 'cheque', [
            'cheque_number' => '100001', 'bank_name' => 'BOC', 'claim_date' => '2026-07-06',
        ]);

        Livewire::actingAs($admin)->test(PurchasesIndex::class)
            ->call('markChequeBounced', $payment->chequeDetail->id);

        // Only one payment attempt exists — count alone must not hide the history.
        $this->assertSame(1, $purchase->payments()->count());

        $this->actingAs($admin)->get('/purchases')
            ->assertOk()
            ->assertSee('bounced - see history')
            ->assertSee('Payment history');
    }
}
