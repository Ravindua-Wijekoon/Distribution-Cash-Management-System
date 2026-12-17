<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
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

class FormCompletionTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function form(): CashForm
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-05-28']);
        foreach ([1000, 2000] as $i => $amount) {
            $shop = Shop::create(['name' => "Shop $i"]);
            CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => $i + 1, 'bill_amount' => $amount]);
        }

        return $form->fresh('lines');
    }

    private function reconcileAll(CashForm $form): CashForm
    {
        $reconciler = new PaymentReconciler();
        foreach ($form->lines as $line) {
            $reconciler->reconcileLine($line, ['cancellation' => 'none', 'cash_amount' => (string) $line->bill_amount]);
        }

        return $form->fresh();
    }

    public function test_confirm_complete_does_not_open_until_all_lines_reconciled(): void
    {
        $admin = $this->admin();
        $form = $this->form();

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('confirmComplete')
            ->assertSet('confirmingComplete', false); // modal stays closed

        $this->assertNotEquals(CashFormStatus::Closed, $form->fresh()->status);
    }

    public function test_confirm_then_complete_locks_the_form(): void
    {
        $admin = $this->admin();
        $form = $this->reconcileAll($this->form());
        $this->assertEquals(CashFormStatus::Reconciled, $form->status); // ready, not yet completed

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('confirmComplete')
            ->assertSet('confirmingComplete', true)  // popup opens
            ->assertSet('locked', false)
            ->call('completeConfirmed')
            ->assertSet('confirmingComplete', false)
            ->assertSet('locked', true);

        $this->assertEquals(CashFormStatus::Closed, $form->fresh()->status);
    }

    public function test_locked_form_rejects_edits(): void
    {
        $admin = $this->admin();
        $form = $this->reconcileAll($this->form());
        $form->update(['status' => CashFormStatus::Closed]);
        $line = $form->lines->first();

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('openLine', $line->id)
            ->assertForbidden();

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('openDepositModal')
            ->assertForbidden();
    }

    public function test_only_admin_can_reopen(): void
    {
        $admin = $this->admin(); // seeds roles
        $form = $this->reconcileAll($this->form());
        $form->update(['status' => CashFormStatus::Closed]);

        // Clerk has "enter payments" but not "edit reconciled forms".
        $clerk = User::factory()->create();
        $clerk->assignRole('office_clerk');

        Livewire::actingAs($clerk)->test(Reconcile::class, ['form' => $form])
            ->call('reopen')
            ->assertForbidden();
        $this->assertEquals(CashFormStatus::Closed, $form->fresh()->status);

        // Admin can.
        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form->fresh()])
            ->call('reopen');
        $this->assertEquals(CashFormStatus::Reconciled, $form->fresh()->status);
    }
}
