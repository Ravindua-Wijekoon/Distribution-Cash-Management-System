<?php

namespace Tests\Feature;

use App\Livewire\CashForms\Reconcile;
use App\Livewire\Import\CashFormImport;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ImportFlowTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function makeUpload(): UploadedFile
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->fromArray(['Manchee', '2026/05/28', 'GALLE/ALUTHGAMA'], null, 'A1');
        $sheet->fromArray(['No.', 'Outlet Name', 'Amount', 'Cash', 'Cheque', 'Credit'], null, 'A2');
        $sheet->fromArray([
            [1, 'Emerald Bay Hotels (Pvt) Ltd', 10000.00],  // exact existing
            [2, 'Brand New Outlet ABC', 5000.00],            // new
        ], null, 'A3');

        $path = tempnam(sys_get_temp_dir(), 'cf_').'.xlsx';
        (new Xlsx($ss))->save($path);

        return UploadedFile::fake()->createWithContent('fs_cash_form.xlsx', file_get_contents($path));
    }

    public function test_full_import_then_reconcile(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE / ALUTHGAMA']);
        Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);

        $component = Livewire::actingAs($admin)
            ->test(CashFormImport::class)
            ->set('dealership_id', $dealership->id)
            ->set('route_id', $route->id)
            ->set('form_date', '2026-05-28')
            ->set('file', $this->makeUpload())
            ->call('parse');

        $rows = $component->get('rows');
        $this->assertCount(2, $rows);
        $this->assertSame('matched', $rows[0]['status']);  // exact existing
        $this->assertSame('new', $rows[1]['status']);      // unknown outlet
        $this->assertSame(1, $component->instance()->unresolvedCount());

        // Resolve the new line by creating the shop, then confirm.
        $component->call('createShop', 1)
            ->assertSet('rows.1.status', 'matched');

        $this->assertSame(0, $component->instance()->unresolvedCount());

        $component->call('confirm')->assertRedirect();

        $this->assertDatabaseHas('cash_forms', [
            'dealership_id' => $dealership->id,
            'route_id' => $route->id,
            'total_billed' => 15000.00,
        ]);
        $this->assertDatabaseCount('cash_form_lines', 2);
        $this->assertDatabaseHas('shops', ['name' => 'BRAND NEW OUTLET ABC']);

        // New shop linked to the route.
        $this->assertEqualsCanonicalizing(
            Shop::pluck('id')->all(),
            $route->shops()->pluck('shops.id')->all()
        );

        // Now reconcile one line via the Reconcile component.
        $form = \App\Models\CashForm::first();
        $line = $form->lines()->first();

        Livewire::actingAs($admin)
            ->test(Reconcile::class, ['form' => $form])
            ->call('openLine', $line->id)
            ->set('cancellation', 'none')
            ->set('cash_amount', (string) $line->bill_amount)
            ->call('saveLine')
            ->assertHasNoErrors();

        $this->assertEquals('completed', $line->fresh()->status->value);
    }

    public function test_create_blank_cash_form_without_uploading_a_file(): void
    {
        $admin = $this->admin();

        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE / ALUTHGAMA']);

        Livewire::actingAs($admin)
            ->test(CashFormImport::class)
            ->set('dealership_id', $dealership->id)
            ->set('route_id', $route->id)
            ->set('form_date', '2026-05-28')
            ->set('blank', true)
            ->call('createBlank')
            ->assertHasNoErrors()
            ->assertRedirect();

        $this->assertDatabaseHas('cash_forms', [
            'dealership_id' => $dealership->id,
            'route_id' => $route->id,
            'total_billed' => 0,
            'source_filename' => null,
        ]);
        $this->assertDatabaseCount('cash_form_lines', 0);

        // Rows can then be added by hand via the existing "add row" flow on Reconcile.
        $form = \App\Models\CashForm::first();
        $shop = Shop::create(['name' => 'Manual Entry Shop']);

        Livewire::actingAs($admin)
            ->test(Reconcile::class, ['form' => $form])
            ->call('openAddLineModal')
            ->call('selectAddLineShop', $shop->id)
            ->set('addLineBillAmount', '2500')
            ->call('saveNewLine')
            ->assertHasNoErrors();

        $this->assertDatabaseCount('cash_form_lines', 1);
        $this->assertDatabaseHas('cash_form_lines', [
            'cash_form_id' => $form->id,
            'shop_id' => $shop->id,
            'bill_amount' => 2500,
            'line_no' => 1,
        ]);
    }
}
