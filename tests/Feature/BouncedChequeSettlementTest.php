<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
use App\Enums\ChequeStatus;
use App\Livewire\BouncedCheques\Index as BouncedChequesIndex;
use App\Livewire\Cheques\Index as ChequesIndex;
use App\Livewire\Import\CashFormImport;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\ChequeDetail;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\CreditPaymentService;
use App\Services\PaymentReconciler;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class BouncedChequeSettlementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    /** A closed cash form with one bounced bill-line cheque for the given shop. */
    private function bouncedBillCheque(Shop $shop, Dealership $dealership, RouteModel $route): ChequeDetail
    {
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-01']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);

        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 4000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-05']],
        ]);
        $form->update(['status' => CashFormStatus::Closed]);

        $cheque = ChequeDetail::firstOrFail();
        $cheque->update(['status' => ChequeStatus::Bounced]);

        return $cheque;
    }

    public function test_partial_then_full_cash_settlement_marks_cheque_settled(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $cheque = $this->bouncedBillCheque($shop, $dealership, $route);

        $component = Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'bill-'.$cheque->id)
            ->set('amount', '1500')
            ->set('paid_on', '2026-06-10')
            ->call('submitSettle');
        $component->assertHasNoErrors();

        $this->assertEquals(ChequeStatus::Bounced, $cheque->fresh()->status);
        $this->assertEquals(1500.0, (float) $cheque->fresh()->settlements()->sum('amount'));

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'bill-'.$cheque->id)
            ->set('amount', '2500')
            ->set('paid_on', '2026-06-15')
            ->call('submitSettle')
            ->assertHasNoErrors();

        $this->assertEquals(ChequeStatus::Settled, $cheque->fresh()->status);
    }

    public function test_settlement_cannot_exceed_remaining_amount(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $cheque = $this->bouncedBillCheque($shop, $dealership, $route);

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'bill-'.$cheque->id)
            ->set('amount', '5000')
            ->set('paid_on', '2026-06-10')
            ->call('submitSettle')
            ->assertHasErrors('amount');

        $this->assertEquals(ChequeStatus::Bounced, $cheque->fresh()->status);
    }

    public function test_settlement_cheque_bouncing_again_reverts_original_to_bounced(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $cheque = $this->bouncedBillCheque($shop, $dealership, $route);

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'bill-'.$cheque->id)
            ->set('amount', '4000')
            ->set('paid_on', '2026-06-10')
            ->set('method', 'cheque')
            ->set('cheque_number', '200002')
            ->set('bank_name', 'HNB')
            ->set('deposit_date', '2026-06-12')
            ->call('submitSettle')
            ->assertHasNoErrors();

        $this->assertEquals(ChequeStatus::Settled, $cheque->fresh()->status);

        $settlementChequeId = $cheque->fresh()->settlements()->first()->chequeDetail->id;

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('markSettlementBounced', $settlementChequeId);

        $this->assertEquals(ChequeStatus::Bounced, $cheque->fresh()->status);
    }

    public function test_settlement_cheque_appears_in_cheques_pipeline_and_bouncing_it_there_reverts_original(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $cheque = $this->bouncedBillCheque($shop, $dealership, $route);

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'bill-'.$cheque->id)
            ->set('amount', '4000')
            ->set('paid_on', '2026-06-10')
            ->set('method', 'cheque')
            ->set('cheque_number', '200002')
            ->set('bank_name', 'HNB')
            ->set('deposit_date', '2026-06-12')
            ->call('submitSettle')
            ->assertHasNoErrors();

        $settlementChequeId = $cheque->fresh()->settlements()->first()->chequeDetail->id;

        Livewire::actingAs($admin)->test(ChequesIndex::class)
            ->assertViewHas('cheques', fn ($cheques) => $cheques->getCollection()
                ->contains(fn ($row) => $row->row_key === 'settlement-'.$settlementChequeId && $row->source === 'settlement'));

        Livewire::actingAs($admin)->test(ChequesIndex::class)
            ->call('markBounced', 'settlement-'.$settlementChequeId);

        $this->assertEquals(ChequeStatus::Bounced, $cheque->fresh()->status);
    }

    public function test_credit_payment_cheque_can_also_be_settled(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-01']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);
        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'credit_amount' => 4000]);
        $form->update(['status' => CashFormStatus::Closed]);

        $payment = (new CreditPaymentService())->pay($shop, $dealership->id, 4000, '2026-06-05', null, 'cheque', [
            'cheque_number' => '300003', 'bank_name' => 'Sampath', 'deposit_date' => '2026-06-06',
        ]);
        $creditCheque = $payment->chequeDetail;
        $creditCheque->update(['status' => ChequeStatus::Bounced]);

        Livewire::actingAs($admin)->test(BouncedChequesIndex::class)
            ->call('openSettle', 'credit-'.$creditCheque->id)
            ->set('amount', '4000')
            ->set('paid_on', '2026-06-10')
            ->call('submitSettle')
            ->assertHasNoErrors();

        $this->assertEquals(ChequeStatus::Settled, $creditCheque->fresh()->status);
    }

    public function test_import_flags_shop_with_unsettled_bounced_cheque_but_does_not_block(): void
    {
        $admin = $this->admin();
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $this->bouncedBillCheque($shop, $dealership, $route);

        Livewire::actingAs($admin)->test(CashFormImport::class)
            ->set('dealership_id', $dealership->id)
            ->assertViewHas('unsettledBounces', fn ($rows) => $rows->get($shop->id) === 4000.0);
    }
}
