<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_index_requires_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $noPerm = User::factory()->create();

        $this->actingAs($noPerm)->get('/reports')->assertForbidden();
    }

    public function test_reports_index_and_pdf_downloads_work_for_viewer(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');

        $this->actingAs($viewer)->get('/reports')->assertOk()->assertSee('Reports');

        $r1 = $this->actingAs($viewer)->get('/reports/collection-summary');
        $r1->assertOk();
        $r1->assertHeader('content-type', 'application/pdf');

        $r2 = $this->actingAs($viewer)->get('/reports/credit');
        $r2->assertOk();
        $r2->assertHeader('content-type', 'application/pdf');

        $r3 = $this->actingAs($viewer)->get('/reports/cheques');
        $r3->assertOk();
        $r3->assertHeader('content-type', 'application/pdf');

        $r4 = $this->actingAs($viewer)->get('/reports/purchasing');
        $r4->assertOk();
        $r4->assertHeader('content-type', 'application/pdf');

        $r5 = $this->actingAs($viewer)->get('/reports/vehicle-expenses');
        $r5->assertOk();
        $r5->assertHeader('content-type', 'application/pdf');
    }

    public function test_cheque_report_scopes_to_dealership_and_received_date_range(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $dealership = \App\Models\Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $otherDealership = \App\Models\Dealership::create(['name' => 'Other', 'code' => 'OTHER']);
        $route = \App\Models\Route::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = \App\Models\Shop::create(['name' => 'Emerald Bay']);

        $form = \App\Models\CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-10']);
        $line = \App\Models\CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 4000]);
        (new \App\Services\PaymentReconciler())->reconcileLine($line, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 4000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-15']],
            'received_date' => '2026-06-10',
        ]);
        $form->update(['status' => \App\Enums\CashFormStatus::Closed]);

        // A cheque outside the date range and one under a different dealership — neither should show up.
        $outOfRange = \App\Models\CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-01-01']);
        $outOfRangeLine = \App\Models\CashFormLine::create(['cash_form_id' => $outOfRange->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 500]);
        (new \App\Services\PaymentReconciler())->reconcileLine($outOfRangeLine, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 500, 'cheque_number' => '200002', 'bank_name' => 'BOC', 'deposit_date' => '2026-01-05']],
            'received_date' => '2026-01-01',
        ]);
        $outOfRange->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $otherRoute = \App\Models\Route::create(['dealership_id' => $otherDealership->id, 'name' => 'MATARA']);
        $otherForm = \App\Models\CashForm::create(['dealership_id' => $otherDealership->id, 'route_id' => $otherRoute->id, 'form_date' => '2026-06-11']);
        $otherLine = \App\Models\CashFormLine::create(['cash_form_id' => $otherForm->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 700]);
        (new \App\Services\PaymentReconciler())->reconcileLine($otherLine, [
            'cancellation' => 'none',
            'cheques' => [['amount' => 700, 'cheque_number' => '300003', 'bank_name' => 'BOC', 'deposit_date' => '2026-06-16']],
            'received_date' => '2026-06-11',
        ]);
        $otherForm->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $analytics = app(\App\Services\AnalyticsService::class);
        $report = $analytics->chequesReceivedReport([
            'dealership_ids' => [$dealership->id],
            'from' => '2026-06-01',
            'to' => '2026-06-30',
        ]);

        $this->assertSame(1, $report['count']);
        $this->assertSame(4000.0, $report['total']);
        $this->assertSame('100001', $report['rows']->first()->cheque_number);
    }

    public function test_credit_report_accepts_route_and_date_range_query_params(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $viewer = User::factory()->create();
        $viewer->assignRole('viewer');

        $dealership = \App\Models\Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = \App\Models\Route::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = \App\Models\Shop::create(['name' => 'Emerald Bay']);
        $form = \App\Models\CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-27']);
        $line = \App\Models\CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 20000]);
        (new \App\Services\PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'cash_amount' => 0, 'credit_amount' => 20000, 'cheques' => []]);
        $form->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $response = $this->actingAs($viewer)->get('/reports/credit?'.http_build_query([
            'dealership_id' => $dealership->id,
            'route_id' => $route->id,
            'from' => '2026-06-01',
            'to' => '2026-06-30',
        ]));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
    }
}
