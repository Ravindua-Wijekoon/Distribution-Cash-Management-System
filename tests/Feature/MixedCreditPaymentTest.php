<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
use App\Livewire\CashForms\Reconcile;
use App\Livewire\CreditPayments\Index as CreditPaymentsIndex;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\CreditPaymentService;
use App\Services\PaymentReconciler;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class MixedCreditPaymentTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    /** A shop with a 10,000 outstanding credit balance with one dealership, from one closed cash form. */
    private function creditScenario(float $bill = 10000): array
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-01']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => $bill]);
        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'credit_amount' => $bill]);
        $form->update(['status' => CashFormStatus::Closed]);

        return compact('dealership', 'route', 'shop');
    }

    public function test_pay_mixed_splits_across_cash_and_multiple_cheques(): void
    {
        $ctx = $this->creditScenario(10000);
        $service = new CreditPaymentService();

        $payments = $service->payMixed(
            $ctx['shop'], $ctx['dealership']->id, 3000,
            [
                ['amount' => 4000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-10'],
                ['amount' => 3000, 'cheque_number' => '100002', 'bank_name' => 'Sampath', 'deposit_date' => '2026-06-12'],
            ],
            '2026-06-05',
        );

        $this->assertCount(3, $payments);
        $this->assertSame(1, $payments->where('method', 'cash')->count());
        $this->assertSame(2, $payments->where('method', 'cheque')->count());
        $this->assertEquals(10000, (float) $payments->sum('amount'));
        $this->assertEquals(0, $service->outstandingBalance($ctx['shop'], $ctx['dealership']->id));
        $this->assertDatabaseCount('credit_payments', 3);
        $this->assertDatabaseCount('credit_payment_cheque_details', 2);
    }

    public function test_pay_mixed_with_only_cash_creates_a_single_payment(): void
    {
        $ctx = $this->creditScenario(5000);
        $service = new CreditPaymentService();

        $payments = $service->payMixed($ctx['shop'], $ctx['dealership']->id, 5000, [], '2026-06-05');

        $this->assertCount(1, $payments);
        $this->assertSame('cash', $payments->first()->method);
    }

    public function test_pay_mixed_rejects_a_cheque_missing_required_fields(): void
    {
        $ctx = $this->creditScenario(5000);
        $service = new CreditPaymentService();

        try {
            $service->payMixed($ctx['shop'], $ctx['dealership']->id, 0, [
                ['amount' => 5000, 'cheque_number' => '', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-10'],
            ], '2026-06-05');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cheques.0.cheque_number', $e->errors());
        }

        $this->assertDatabaseCount('credit_payments', 0);
    }

    public function test_pay_mixed_rejects_a_split_that_exceeds_the_outstanding_balance(): void
    {
        $ctx = $this->creditScenario(5000);
        $service = new CreditPaymentService();

        try {
            $service->payMixed($ctx['shop'], $ctx['dealership']->id, 3000, [
                ['amount' => 3000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-10'],
            ], '2026-06-05');
            $this->fail('Expected a ValidationException.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('cash_amount', $e->errors());
        }

        // Nothing recorded — the whole split rolls back together.
        $this->assertDatabaseCount('credit_payments', 0);
        $this->assertEquals(5000, $service->outstandingBalance($ctx['shop'], $ctx['dealership']->id));
    }

    public function test_credit_payments_page_records_a_mixed_cash_and_cheque_payment(): void
    {
        $admin = $this->admin();
        $ctx = $this->creditScenario(10000);

        Livewire::actingAs($admin)->test(CreditPaymentsIndex::class)
            ->set('dealership_id', $ctx['dealership']->id)
            ->call('selectShop', $ctx['shop']->id)
            ->set('paid_on', '2026-06-05')
            ->set('cash_amount', '4000')
            ->call('addCheque')
            ->set('cheques.0.amount', '6000')
            ->set('cheques.0.cheque_number', '100001')
            ->set('cheques.0.bank_name', 'BOC')
            ->set('cheques.0.deposit_date', '2026-06-10')
            ->call('pay')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('credit_payments', 2);
        $this->assertDatabaseHas('credit_payments', ['shop_id' => $ctx['shop']->id, 'method' => 'cash', 'amount' => 4000]);
        $this->assertDatabaseHas('credit_payments', ['shop_id' => $ctx['shop']->id, 'method' => 'cheque', 'amount' => 6000]);
        $this->assertEquals(0, (new CreditPaymentService())->outstandingBalance($ctx['shop'], $ctx['dealership']->id));
    }

    public function test_credit_payments_page_rejects_an_empty_submission(): void
    {
        $admin = $this->admin();
        $ctx = $this->creditScenario(10000);

        Livewire::actingAs($admin)->test(CreditPaymentsIndex::class)
            ->set('dealership_id', $ctx['dealership']->id)
            ->call('selectShop', $ctx['shop']->id)
            ->set('paid_on', '2026-06-05')
            ->call('pay')
            ->assertHasErrors('cash_amount');

        $this->assertDatabaseCount('credit_payments', 0);
    }

    public function test_reconcile_credit_pay_modal_records_a_mixed_payment(): void
    {
        $admin = $this->admin();
        $ctx = $this->creditScenario(10000);

        // A separate, currently-open cash form for this dealership/route — the modal exists to let
        // the rep collect an older balance while dropping off today's bills.
        $today = CashForm::create([
            'dealership_id' => $ctx['dealership']->id, 'route_id' => $ctx['route']->id,
            'form_date' => '2026-06-20', 'status' => CashFormStatus::Issued,
        ]);

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $today])
            ->call('openCreditPayModal')
            ->call('selectCreditPayShop', $ctx['shop']->id)
            ->set('creditPayCashAmount', '2500')
            ->call('addCreditPayCheque')
            ->set('creditPayCheques.0.amount', '7500')
            ->set('creditPayCheques.0.cheque_number', '200002')
            ->set('creditPayCheques.0.bank_name', 'HNB')
            ->set('creditPayCheques.0.deposit_date', '2026-06-25')
            ->call('payCredit')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('credit_payments', 2);
        $this->assertDatabaseHas('credit_payments', ['shop_id' => $ctx['shop']->id, 'cash_form_id' => $today->id, 'method' => 'cash', 'amount' => 2500]);
        $this->assertDatabaseHas('credit_payments', ['shop_id' => $ctx['shop']->id, 'cash_form_id' => $today->id, 'method' => 'cheque', 'amount' => 7500]);
        $this->assertEquals(0, (new CreditPaymentService())->outstandingBalance($ctx['shop'], $ctx['dealership']->id));
    }
}
