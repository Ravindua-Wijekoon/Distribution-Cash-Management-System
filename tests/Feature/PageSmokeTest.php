<?php

namespace Tests\Feature;

use App\Models\CashForm;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageSmokeTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(DemoDataSeeder::class);

        return User::where('email', 'admin@kms.test')->first();
    }

    /** Minimal dealership/route/shop fixture — DemoDataSeeder no longer ships this for production. */
    private function route(): RouteModel
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);

        return RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE / ALUTHGAMA']);
    }

    public function test_all_primary_pages_render(): void
    {
        $admin = $this->admin();
        $route = $this->route();
        $shop = Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);
        $route->shops()->attach($shop->id, ['sort_order' => 0]);

        $uris = [
            '/dashboard',
            '/cash-forms',
            '/cheques',
            '/import',
            '/users',
            '/dealerships',
            '/routes',
            '/vehicles',
            '/vehicle-expenses',
            '/shops',
            '/shops/'.$shop->id,
            '/purchases',
        ];

        foreach ($uris as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }
    }

    public function test_reconcile_page_renders_for_a_form(): void
    {
        $admin = $this->admin();
        $route = $this->route();
        $shop = Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);

        // Minimal issued form with one line.
        $form = CashForm::create([
            'dealership_id' => $route->dealership_id,
            'route_id' => $route->id,
            'form_date' => '2026-05-28',
        ]);
        $form->lines()->create([
            'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 1000,
        ]);

        $this->actingAs($admin)->get('/cash-forms/'.$form->id.'/reconcile')->assertOk();
    }
}
