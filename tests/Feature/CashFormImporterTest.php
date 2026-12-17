<?php

namespace Tests\Feature;

use App\Enums\CashFormStatus;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Services\CashFormImporter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashFormImporterTest extends TestCase
{
    use RefreshDatabase;

    private function context(): array
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE / ALUTHGAMA']);

        return [
            'dealership_id' => $dealership->id,
            'route_id' => $route->id,
            'vehicle_id' => null,
            'form_date' => '2026-05-28',
            'reference_no' => 'RUN-1',
            'source_filename' => 'fs_cash_form.xlsx',
            'created_by' => null,
        ];
    }

    public function test_confirm_creates_form_lines_and_links_route(): void
    {
        $ctx = $this->context();
        $shopA = Shop::create(['name' => 'Tharanka Lanka Enterprises (Pvt) Ltd']);
        $shopB = Shop::create(['name' => 'La Forteresse (Pvt) Ltd']);

        $rows = [
            ['shop_id' => $shopA->id, 'line_no' => 1, 'section_label' => null, 'parsed_name' => 'Tharanka Lanka Enterprises (Pvt) Ltd', 'amount' => 25278.79],
            ['shop_id' => $shopB->id, 'line_no' => 2, 'section_label' => 'T/C', 'parsed_name' => 'La Forteresse (Pvt) Ltd', 'amount' => 1000.00],
            ['shop_id' => $shopB->id, 'line_no' => 3, 'section_label' => 'T/C', 'parsed_name' => 'La Forteresse (Pvt) Ltd', 'amount' => 2000.00],
        ];

        $form = (new CashFormImporter())->confirm($ctx, $rows);

        $this->assertEquals(CashFormStatus::Issued, $form->status);
        $this->assertEquals(28278.79, (float) $form->total_billed);
        $this->assertCount(3, $form->lines);

        // Repeated outlet stays two distinct lines for the same shop.
        $this->assertSame(2, $form->lines->where('shop_id', $shopB->id)->count());

        // Both shops linked to the route.
        $route = RouteModel::find($ctx['route_id']);
        $this->assertEqualsCanonicalizing([$shopA->id, $shopB->id], $route->shops()->pluck('shops.id')->all());
    }

    public function test_confirm_captures_alias_for_noisy_spelling(): void
    {
        $ctx = $this->context();
        $shop = Shop::create(['name' => 'Nooit Gedacht Castle O Villa Resort']);

        $rows = [
            ['shop_id' => $shop->id, 'line_no' => 1, 'section_label' => null, 'parsed_name' => 'NOOIT GEDACHT CASTLE O VILLA', 'amount' => 5827.25],
        ];

        (new CashFormImporter())->confirm($ctx, $rows);

        $this->assertDatabaseHas('shop_aliases', [
            'shop_id' => $shop->id,
            'alias_text' => 'NOOIT GEDACHT CASTLE O VILLA',
        ]);
    }
}
