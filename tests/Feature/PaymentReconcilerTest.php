<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
use App\Enums\LineStatus;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Services\PaymentReconciler;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PaymentReconcilerTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_split_cash_cheque_credit_balances_and_completes_line(): void
    {
        $form = $this->makeForm([10000]);
        $line = $form->lines->first();

        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cash_amount' => 4000,
            'credit_amount' => 2000,
            'cheques' => [
                ['amount' => 4000, 'cheque_number' => '123456', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-10'],
            ],
        ]);

        $line->refresh();
        $this->assertEquals(LineStatus::Completed, $line->status);
        $this->assertEquals(4000, (float) $line->cash_amount);
        $this->assertEquals(4000, (float) $line->cheque_amount);
        $this->assertEquals(2000, (float) $line->credit_amount);
        $this->assertEquals(10000, (float) $line->purchased_amount);
        $this->assertDatabaseHas('cheque_details', ['cheque_number' => '123456', 'bank_name' => 'BOC']);
        $this->assertDatabaseCount('shop_transactions', 1);
    }

    public function test_unbalanced_line_is_rejected(): void
    {
        $form = $this->makeForm([10000]);
        $line = $form->lines->first();

        $this->expectException(ValidationException::class);
        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none', 'cash_amount' => 3000, 'credit_amount' => 1000, 'cheques' => [],
        ]);
    }

    public function test_full_cancellation_zeroes_payments(): void
    {
        $form = $this->makeForm([5000]);
        $line = $form->lines->first();

        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'full', 'cash_amount' => 9999]);

        $line->refresh();
        $this->assertEquals(LineStatus::Cancelled, $line->status);
        $this->assertEquals(5000, (float) $line->cancelled_amount);
        $this->assertEquals(0, (float) $line->cash_amount);
        $this->assertEquals(0, (float) $line->purchased_amount);
    }

    public function test_partial_cancellation_requires_settled_remainder(): void
    {
        $form = $this->makeForm([8000]);
        $line = $form->lines->first();

        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'partial', 'cancelled_amount' => 3000, 'cash_amount' => 5000, 'cheques' => [],
        ]);

        $line->refresh();
        $this->assertEquals(LineStatus::PartiallyCancelled, $line->status);
        $this->assertEquals(3000, (float) $line->cancelled_amount);
        $this->assertEquals(5000, (float) $line->purchased_amount);
    }

    public function test_cheque_without_details_is_rejected(): void
    {
        $form = $this->makeForm([2000]);
        $line = $form->lines->first();

        $this->expectException(ValidationException::class);
        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 2000, 'cheque_number' => '', 'bank_name' => '', 'deposit_date' => '']],
        ]);
    }

    public function test_cheque_number_must_be_six_digits(): void
    {
        $form = $this->makeForm([2000]);
        $line = $form->lines->first();

        $this->expectException(ValidationException::class);
        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 2000, 'cheque_number' => '12345', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-10']],
        ]);
    }

    public function test_form_status_progresses_with_line_reconciliation(): void
    {
        $form = $this->makeForm([1000, 2000]);
        $reconciler = new PaymentReconciler();

        $reconciler->reconcileLine($form->lines[0], ['cancellation' => 'none', 'cash_amount' => 1000]);
        $this->assertEquals(CashFormStatus::PartiallyReconciled, $form->fresh()->status);

        $reconciler->reconcileLine($form->lines[1], ['cancellation' => 'none', 'cash_amount' => 2000]);
        $form->refresh();
        $this->assertEquals(CashFormStatus::Reconciled, $form->status);
        $this->assertEquals(3000, (float) $form->total_cash);
    }
}
