<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
use App\Enums\LineStatus;
use App\Livewire\CashForms\Reconcile;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AddCashFormLineTest extends TestCase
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

        return CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-05-28'])->fresh();
    }

    public function test_can_add_a_new_row_with_the_next_line_number(): void
    {
        $admin = $this->admin();
        $form = $this->form();
        $shop = Shop::create(['name' => 'Emerald Bay']);
        CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 1000]);

        $newShop = Shop::create(['name' => 'Golden Sands']);

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('openAddLineModal')
            ->set('addLineShopSearch', 'Golden')
            ->call('selectAddLineShop', $newShop->id)
            ->set('addLineBillAmount', '2500')
            ->call('saveNewLine')
            ->assertHasNoErrors();

        $this->assertEquals(2, $form->lines()->count());
        $line = $form->lines()->where('shop_id', $newShop->id)->firstOrFail();
        $this->assertEquals(2, $line->line_no);
        $this->assertEquals(2500, (float) $line->bill_amount);
        $this->assertEquals(LineStatus::Pending, $line->status);
    }

    public function test_cannot_add_a_row_without_selecting_a_shop(): void
    {
        $admin = $this->admin();
        $form = $this->form();

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('openAddLineModal')
            ->set('addLineBillAmount', '500')
            ->call('saveNewLine')
            ->assertHasErrors('addLineShopId');

        $this->assertEquals(0, $form->lines()->count());
    }

    public function test_cannot_add_a_row_to_a_completed_form(): void
    {
        $admin = $this->admin();
        $form = $this->form();
        $form->update(['status' => CashFormStatus::Closed, 'closed_at' => now()]);
        $shop = Shop::create(['name' => 'Emerald Bay']);

        Livewire::actingAs($admin)->test(Reconcile::class, ['form' => $form])
            ->call('selectAddLineShop', $shop->id)
            ->set('addLineBillAmount', '500')
            ->call('saveNewLine')
            ->assertForbidden();
    }
}
