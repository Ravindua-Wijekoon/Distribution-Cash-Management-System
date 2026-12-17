<?php

namespace Tests\Feature;

use App\Enums\ChequeStatus;
use App\Livewire\Cheques\Index as ChequesIndex;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\ChequeDetail;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\PaymentReconciler;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Tests\TestCase;

class ChequeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function chequeLine(): ChequeDetail
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-05-28']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);

        (new PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 4000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-10']],
        ]);

        return ChequeDetail::firstOrFail();
    }

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    public function test_cheque_advances_through_lifecycle(): void
    {
        $admin = $this->admin();
        $cheque = $this->chequeLine();

        Livewire::actingAs($admin)->test(ChequesIndex::class)
            ->call('markDeposited', 'bill-'.$cheque->id);
        $this->assertEquals(ChequeStatus::Deposited, $cheque->fresh()->status);

        Livewire::actingAs($admin)->test(ChequesIndex::class)
            ->call('markCleared', 'bill-'.$cheque->id);
        $fresh = $cheque->fresh();
        $this->assertEquals(ChequeStatus::Cleared, $fresh->status);
        $this->assertNotNull($fresh->cleared_date);
    }

    public function test_cash_form_export_downloads(): void
    {
        Excel::fake();
        $admin = $this->admin();
        $cheque = $this->chequeLine();
        $form = CashForm::first();

        $this->actingAs($admin)->get(route('cash-forms.export', $form))->assertOk();
        Excel::assertDownloaded('cash-form-20260528-galle.xlsx');
    }
}
