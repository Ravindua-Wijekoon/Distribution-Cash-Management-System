<?php

namespace Tests\Feature;

use App\Livewire\Dashboard;
use App\Models\CashForm;
use App\Models\CashFormLine;
use App\Models\Dealership;
use App\Models\Route as RouteModel;
use App\Models\Shop;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\CreditPaymentService;
use App\Services\PaymentReconciler;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private function reconciledScenario(): array
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);

        $form = CashForm::create([
            'dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-05-28',
        ]);

        $reconciler = new PaymentReconciler();

        $l1 = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 10000]);
        $reconciler->reconcileLine($l1, [
            'cancellation' => 'none', 'cash_amount' => 6000, 'credit_amount' => 0,
            'cheques' => [['amount' => 4000, 'cheque_number' => '100001', 'bank_name' => 'BOC', 'deposit_date' => now()->addDays(3)->toDateString()]],
        ]);

        $l2 = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 2, 'bill_amount' => 5000]);
        $reconciler->reconcileLine($l2, ['cancellation' => 'none', 'cash_amount' => 2000, 'credit_amount' => 3000, 'cheques' => []]);

        // Forms only feed analytics once completed.
        $form->update(['status' => \App\Enums\CashFormStatus::Closed]);

        return compact('dealership', 'route', 'shop', 'form');
    }

    public function test_uncompleted_form_is_excluded_from_analytics(): void
    {
        $ctx = $this->reconciledScenario();
        // Reopen it (no longer completed) — analytics must drop it.
        $ctx['form']->update(['status' => \App\Enums\CashFormStatus::Reconciled]);

        $s = (new AnalyticsService())->operationalSummary([]);

        $this->assertEquals(0, $s['billed']);
        $this->assertEquals(0, $s['collected']);
        $this->assertEquals(0, $s['forms_reconciled']);
        $this->assertEquals(1, $s['forms_total']); // still counted as an existing form
    }

    public function test_operational_summary_aggregates_ledger(): void
    {
        $this->reconciledScenario();
        $s = (new AnalyticsService())->operationalSummary([]);

        $this->assertEquals(15000, $s['billed']);
        $this->assertEquals(8000, $s['cash']);
        $this->assertEquals(4000, $s['cheque']);
        $this->assertEquals(3000, $s['credit']);
        $this->assertEquals(12000, $s['collected']);
        $this->assertEquals(80.0, $s['collection_rate']); // 12000 / 15000 purchased
    }

    public function test_credit_repayment_is_credited_to_the_billed_period_via_fifo(): void
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);
        $reconciler = new PaymentReconciler();

        $juneForm = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-27']);
        $juneLine = CashFormLine::create(['cash_form_id' => $juneForm->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 20000]);
        $reconciler->reconcileLine($juneLine, ['cancellation' => 'none', 'cash_amount' => 0, 'credit_amount' => 20000, 'cheques' => []]);
        $juneForm->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $julyForm = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-07-02']);
        $julyLine = CashFormLine::create(['cash_form_id' => $julyForm->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 10000]);
        $reconciler->reconcileLine($julyLine, ['cancellation' => 'none', 'cash_amount' => 0, 'credit_amount' => 10000, 'cheques' => []]);
        $julyForm->update(['status' => \App\Enums\CashFormStatus::Closed]);

        // One payment today covers June's bill in full and part of July's, oldest first.
        (new CreditPaymentService())->pay($shop, $dealership->id, 25000, '2026-07-20');

        $analytics = new AnalyticsService();

        $june = $analytics->operationalSummary(['from' => '2026-06-01', 'to' => '2026-06-30']);
        $this->assertEquals(0, $june['credit']);
        $this->assertEquals(20000, $june['collected']);

        $july = $analytics->operationalSummary(['from' => '2026-07-01', 'to' => '2026-07-31']);
        $this->assertEquals(5000, $july['credit']);
        $this->assertEquals(5000, $july['collected']);

        // The all-time, non-date-filtered receivables snapshot still shows the true remaining balance.
        $this->assertEquals(5000, $analytics->receivables([])['total']);
    }

    public function test_credit_report_can_be_scoped_to_route_and_to_bills_issued_in_a_date_range(): void
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $routeA = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $routeB = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'MATARA']);
        $shop = Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);
        $reconciler = new PaymentReconciler();

        $juneForm = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $routeA->id, 'form_date' => '2026-06-27']);
        $juneLine = CashFormLine::create(['cash_form_id' => $juneForm->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 20000]);
        $reconciler->reconcileLine($juneLine, ['cancellation' => 'none', 'cash_amount' => 0, 'credit_amount' => 20000, 'cheques' => []]);
        $juneForm->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $julyForm = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $routeB->id, 'form_date' => '2026-07-02']);
        $julyLine = CashFormLine::create(['cash_form_id' => $julyForm->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 10000]);
        $reconciler->reconcileLine($julyLine, ['cancellation' => 'none', 'cash_amount' => 0, 'credit_amount' => 10000, 'cheques' => []]);
        $julyForm->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $analytics = new AnalyticsService();

        // Default: unscoped, both bills count.
        $this->assertEquals(30000, $analytics->receivables([])['total']);

        // Route-scoped (route_id already worked before this change — confirm it still does).
        $this->assertEquals(20000, $analytics->receivables(['route_id' => $routeA->id])['total']);

        // Date-scoped, opted into via $scopeToDateRange — only the June bill.
        $june = $analytics->receivables(['from' => '2026-06-01', 'to' => '2026-06-30'], true);
        $this->assertEquals(20000, $june['total']);

        // The same from/to passed WITHOUT opting in is ignored, per receivables()'s default contract.
        $this->assertEquals(30000, $analytics->receivables(['from' => '2026-06-01', 'to' => '2026-06-30'])['total']);

        // creditGracePeriodExceeded() must stay unaffected by from/to regardless — it strips them defensively.
        $withDates = $analytics->creditGracePeriodExceeded(['from' => '2026-06-01', 'to' => '2026-06-30'], withinDays: 999999);
        $withoutDates = $analytics->creditGracePeriodExceeded([], withinDays: 999999);
        $this->assertEquals($withoutDates->sum('total'), $withDates->sum('total'));
    }

    public function test_reversing_a_credit_payment_reverts_the_period_scoped_collected_and_credit_figures(): void
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE']);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);
        $reconciler = new PaymentReconciler();

        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => '2026-06-27']);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 20000]);
        $reconciler->reconcileLine($line, ['cancellation' => 'none', 'cash_amount' => 0, 'credit_amount' => 20000, 'cheques' => []]);
        $form->update(['status' => \App\Enums\CashFormStatus::Closed]);

        $service = new CreditPaymentService();
        $payment = $service->pay($shop, $dealership->id, 20000, '2026-07-20');

        $analytics = new AnalyticsService();
        $filters = ['from' => '2026-06-01', 'to' => '2026-06-30'];
        $this->assertEquals(0, $analytics->operationalSummary($filters)['credit']);
        $this->assertEquals(20000, $analytics->operationalSummary($filters)['collected']);

        $service->reverse($payment, 'Recorded against the wrong shop');

        $summary = $analytics->operationalSummary($filters);
        $this->assertEquals(20000, $summary['credit']);
        $this->assertEquals(0, $summary['collected']);
        $this->assertEquals(20000, $analytics->receivables([])['total']);
    }

    public function test_cheque_pipeline_and_receivables(): void
    {
        $this->reconciledScenario();
        $analytics = new AnalyticsService();

        $pipeline = $analytics->chequePipeline([]);
        $this->assertEquals(1, $pipeline['upcoming']->sum('count'));

        $receivables = $analytics->receivables([]);
        $this->assertEquals(3000, $receivables['total']);
    }

    public function test_shop_breakdown_groups_by_dealership(): void
    {
        $ctx = $this->reconciledScenario();
        $breakdown = (new AnalyticsService())->shopBreakdown($ctx['shop']);

        $this->assertCount(1, $breakdown);
        $row = $breakdown->first();
        $this->assertEquals(15000, $row->billed);
        $this->assertEquals(3000, $row->credit);
    }

    /**
     * A grace period that runs out exactly today already counts as exceeded, not just strictly-past
     * ones. $closedDaysAgo defaults to the same as $formDaysAgo (form closed same-day, the common
     * case) but can be overridden to prove the grace period is counted from form_date, not closed_at.
     */
    private function creditWithGrace(int $graceDays, int $formDaysAgo, ?int $closedDaysAgo = null): \App\Models\ShopTransaction
    {
        $dealership = Dealership::create(['name' => 'Manchee', 'code' => 'MANCHEE', 'grace_period_days' => $graceDays]);
        $route = RouteModel::create(['dealership_id' => $dealership->id, 'name' => 'GALLE']);
        $shop = Shop::create(['name' => 'Emerald Bay Hotels (Pvt) Ltd']);

        $form = CashForm::create(['dealership_id' => $dealership->id, 'route_id' => $route->id, 'form_date' => now()->subDays($formDaysAgo)->toDateString()]);
        $line = CashFormLine::create(['cash_form_id' => $form->id, 'shop_id' => $shop->id, 'line_no' => 1, 'bill_amount' => 5000]);
        (new PaymentReconciler())->reconcileLine($line, ['cancellation' => 'none', 'credit_amount' => 5000]);
        $form->update(['status' => \App\Enums\CashFormStatus::Closed, 'closed_at' => now()->subDays($closedDaysAgo ?? $formDaysAgo)]);

        return \App\Models\ShopTransaction::where('shop_id', $shop->id)->firstOrFail();
    }

    /** The grace period is counted from the bill's own date, not from whenever the form happened to be reconciled/closed. */
    public function test_grace_period_is_counted_from_form_date_not_closed_at(): void
    {
        // Billed 10 days ago (grace period of 5 days ran out 5 days ago), but the form was only closed today.
        $this->creditWithGrace(graceDays: 5, formDaysAgo: 10, closedDaysAgo: 0);

        $exceeded = (new AnalyticsService())->creditGracePeriodExceeded([]);

        $this->assertCount(1, $exceeded);
        $this->assertTrue($exceeded->first()->shops->first()->is_exceeded);
    }

    public function test_credit_exceeding_grace_period_exactly_today_is_included(): void
    {
        // Closed 5 days ago with a 5-day grace period: the grace period runs out today.
        $this->creditWithGrace(graceDays: 5, formDaysAgo: 5);

        $exceeded = (new AnalyticsService())->creditGracePeriodExceeded([]);

        $this->assertCount(1, $exceeded);
        $this->assertEquals(5000, $exceeded->first()->total);
        $this->assertTrue($exceeded->first()->shops->first()->is_exceeded);
    }

    /** There's no lower bound on the lookahead — credit exceeded long ago stays flagged, not just recent breaches. */
    public function test_credit_exceeded_ten_days_ago_is_still_included(): void
    {
        // Closed 15 days ago with a 5-day grace period: it ran out 10 days ago.
        $this->creditWithGrace(graceDays: 5, formDaysAgo: 15);

        $exceeded = (new AnalyticsService())->creditGracePeriodExceeded([]);

        $this->assertCount(1, $exceeded);
        $this->assertTrue($exceeded->first()->shops->first()->is_exceeded);
    }

    /** Grace period runs out tomorrow — within the default 2-day lookahead, but not exceeded yet. */
    public function test_credit_exceeding_grace_period_within_two_days_is_included_but_not_flagged_exceeded(): void
    {
        // Closed 4 days ago with a 5-day grace period: one day still to go.
        $this->creditWithGrace(graceDays: 5, formDaysAgo: 4);

        $exceeded = (new AnalyticsService())->creditGracePeriodExceeded([]);

        $this->assertCount(1, $exceeded);
        $this->assertFalse($exceeded->first()->shops->first()->is_exceeded);
    }

    public function test_credit_exceeding_grace_period_beyond_the_lookahead_window_is_excluded(): void
    {
        // Closed 1 day ago with a 5-day grace period: 4 days still to go — past the 2-day window.
        $this->creditWithGrace(graceDays: 5, formDaysAgo: 1);

        $exceeded = (new AnalyticsService())->creditGracePeriodExceeded([]);

        $this->assertCount(0, $exceeded);
    }

    public function test_dashboard_shows_top_banner_when_credit_has_exceeded_or_will_soon(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        // Grace period runs out today, so it's already exceeded.
        $this->creditWithGrace(graceDays: 5, formDaysAgo: 5);

        Livewire::actingAs($admin)->test(Dashboard::class)
            ->assertSee('check the section below')
            ->assertSee('Exceeded');
    }

    public function test_dashboard_hides_banner_when_nothing_exceeded_or_due_soon(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        Livewire::actingAs($admin)->test(Dashboard::class)
            ->assertDontSee('check the section below');
    }
}
