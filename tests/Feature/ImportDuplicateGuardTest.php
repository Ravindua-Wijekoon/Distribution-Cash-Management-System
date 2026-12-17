<?php

namespace Tests\Feature;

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

class ImportDuplicateGuardTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $u = User::factory()->create();
        $u->assignRole('admin');

        return $u;
    }

    private function upload(array $bodyRows): UploadedFile
    {
        $ss = new Spreadsheet();
        $sheet = $ss->getActiveSheet();
        $sheet->fromArray(['Manchee', '2026/05/28', 'GALLE'], null, 'A1');
        $sheet->fromArray(['No.', 'Outlet Name', 'Amount', 'Cash', 'Cheque', 'Credit'], null, 'A2');
        $sheet->fromArray($bodyRows, null, 'A3');

        $path = tempnam(sys_get_temp_dir(), 'cf_').'.xlsx';
        (new Xlsx($ss))->save($path);

        return UploadedFile::fake()->createWithContent('form.xlsx', file_get_contents($path));
    }

    private function context(): array
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);

        return [$dealership, $route];
    }

    public function test_creating_a_new_shop_auto_links_repeated_rows(): void
    {
        Storage::fake('local');
        [$dealership, $route] = $this->context();

        $component = Livewire::actingAs($this->admin())
            ->test(CashFormImport::class)
            ->set('dealership_id', $dealership->id)
            ->set('route_id', $route->id)
            ->set('form_date', '2026-05-28')
            ->set('file', $this->upload([
                [1, 'Brand New Outlet ABC', 1000],
                [2, 'Brand New Outlet ABC', 2000], // same outlet, repeated
                [3, 'Brand New Outlet ABC', 3000],
            ]))
            ->call('parse');

        $this->assertSame(3, $component->instance()->unresolvedCount());

        // Create the shop once on the first row → the other two auto-link.
        $component->call('createShop', 0);

        $this->assertSame(0, $component->instance()->unresolvedCount());
        $this->assertEquals(1, Shop::where('name', 'BRAND NEW OUTLET ABC')->count());

        $rows = $component->get('rows');
        $this->assertSame($rows[0]['shop_id'], $rows[1]['shop_id']);
        $this->assertSame($rows[0]['shop_id'], $rows[2]['shop_id']);
    }

    public function test_create_new_shows_a_plain_confirmation_even_when_a_lookalike_exists(): void
    {
        Storage::fake('local');
        [$dealership, $route] = $this->context();
        Shop::create(['name' => 'Galle Face Hotel Colombo']);

        $component = Livewire::actingAs($this->admin())
            ->test(CashFormImport::class)
            ->set('dealership_id', $dealership->id)
            ->set('route_id', $route->id)
            ->set('form_date', '2026-05-28')
            ->set('file', $this->upload([[1, 'Galle Face Hotal Colomba', 5000]]))
            ->call('parse');

        // No duplicate lookup — just a plain "are you sure" confirmation.
        $component->call('promptCreate', 0)
            ->assertSet('creatingRow', 0)
            ->assertSee('Create new shop')
            ->assertDontSee('Possible duplicate shop');

        $this->assertEquals(1, Shop::count()); // nothing created yet

        $component->call('createShop', 0)->assertSet('creatingRow', null);
        $this->assertEquals(2, Shop::count());
    }
}
