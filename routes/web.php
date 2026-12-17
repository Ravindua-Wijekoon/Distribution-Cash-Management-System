<?php

use App\Http\Controllers\CashFormExportController;
use App\Http\Controllers\Reports\ChequeReportController;
use App\Http\Controllers\Reports\ClaimsReportController;
use App\Http\Controllers\Reports\CollectionSummaryReportController;
use App\Http\Controllers\Reports\CreditReportController;
use App\Http\Controllers\Reports\DistributionExpenseReportController;
use App\Http\Controllers\Reports\PurchasingReportController;
use App\Http\Controllers\Reports\StatutoryPaymentReportController;
use App\Http\Controllers\Reports\TaxPaymentReportController;
use App\Http\Controllers\Reports\VehicleExpenseReportController;
use App\Http\Controllers\SalaryFileExportController;
use App\Livewire\BouncedCheques\Index as BouncedChequesIndex;
use App\Livewire\CashForms\Index as CashFormsIndex;
use App\Livewire\CashForms\Reconcile as CashFormReconcile;
use App\Livewire\Cheques\Index as ChequesIndex;
use App\Livewire\Claims\Index as ClaimsIndex;
use App\Livewire\Claims\Show as ClaimsShow;
use App\Livewire\CreditPayments\Index as CreditPaymentsIndex;
use App\Livewire\Dashboard;
use App\Livewire\DistributionExpenses\Index as DistributionExpensesIndex;
use App\Livewire\Import\CashFormImport;
use App\Livewire\MasterData\ClaimTypes;
use App\Livewire\MasterData\Dealerships;
use App\Livewire\MasterData\DistributionExpenseTypes;
use App\Livewire\MasterData\Employees;
use App\Livewire\MasterData\RouteShops;
use App\Livewire\MasterData\Routes as RoutesPage;
use App\Livewire\MasterData\Shops as ShopsPage;
use App\Livewire\MasterData\TaxTypes;
use App\Livewire\MasterData\Vehicles;
use App\Livewire\Purchases\Index as PurchasesIndex;
use App\Livewire\Reports\Index as ReportsIndex;
use App\Livewire\Salaries\Index as SalariesIndex;
use App\Livewire\Salaries\Show as SalariesShow;
use App\Livewire\Shops\Show as ShopShow;
use App\Livewire\StatutoryPayments\Index as StatutoryPaymentsIndex;
use App\Livewire\TaxPayments\Index as TaxPaymentsIndex;
use App\Livewire\Users\Index as UsersIndex;
use App\Livewire\VehicleExpenses\Index as VehicleExpensesIndex;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route(auth()->check() ? 'dashboard' : 'login'));

/*
 * Persist the user's light/dark preference to their account. Guest/login
 * pages are always light, so this only ever matters once signed in.
 */
Route::post('preferences/theme', function (Request $request) {
    $theme = $request->input('theme') === 'dark' ? 'dark' : 'light';

    $request->user()?->update(['theme' => $theme]);

    return response()->noContent();
})->middleware('auth')->name('theme.update');

Route::get('dashboard', Dashboard::class)
    ->middleware(['auth', 'verified', 'permission:view dashboard'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::post('logout', function (\App\Livewire\Actions\Logout $logout) {
    $logout();

    return redirect('/');
})->middleware('auth')->name('logout');

Route::middleware(['auth'])->group(function () {
    // --- User management (admin) ---
    Route::middleware('permission:manage users')->group(function () {
        Route::get('users', UsersIndex::class)->name('users.index');
    });

    // --- Master data (admin only) ---
    Route::middleware('permission:manage master data')->group(function () {
        Route::get('dealerships', Dealerships::class)->name('dealerships.index');
        Route::get('routes', RoutesPage::class)->name('routes.index');
        Route::get('routes/{route}/shops', RouteShops::class)->name('routes.shops');
        Route::get('vehicles', Vehicles::class)->name('vehicles.index');
        Route::get('vehicle-expenses', VehicleExpensesIndex::class)->name('vehicle-expenses.index');
        Route::get('shops', ShopsPage::class)->name('shops.index');
        Route::get('claim-types', ClaimTypes::class)->name('claim-types.index');
        Route::get('tax-types', TaxTypes::class)->name('tax-types.index');
        Route::get('distribution-expense-types', DistributionExpenseTypes::class)->name('distribution-expense-types.index');
        Route::get('employees', Employees::class)->name('employees.index');
    });

    // --- Cash form import (upload permission) ---
    Route::middleware('permission:upload cash form')->group(function () {
        Route::get('import', CashFormImport::class)->name('cash-forms.import');
    });

    // --- Credit repayments (office clerks who enter payments) ---
    Route::middleware('permission:enter payments')->group(function () {
        Route::get('credit-payments', CreditPaymentsIndex::class)->name('credit-payments.index');
        Route::get('bounced-cheques', BouncedChequesIndex::class)->name('bounced-cheques.index');
        Route::get('purchases', PurchasesIndex::class)->name('purchases.index');
        Route::get('claims', ClaimsIndex::class)->name('claims.index');
        Route::get('claims/{claim}', ClaimsShow::class)->name('claims.show');
        Route::get('statutory-payments', StatutoryPaymentsIndex::class)->name('statutory-payments.index');
        Route::get('tax-payments', TaxPaymentsIndex::class)->name('tax-payments.index');
        Route::get('distribution-expenses', DistributionExpensesIndex::class)->name('distribution-expenses.index');
        Route::get('salary', SalariesIndex::class)->name('salary.index');
        Route::get('salary/{salaryFile}', SalariesShow::class)->name('salary.show');
        Route::get('salary/{salaryFile}/export', SalaryFileExportController::class)->name('salary.export');
    });

    // --- Viewing forms / reconciliation / shop drill-down / cheques (dashboard viewers) ---
    Route::middleware('permission:view dashboard')->group(function () {
        Route::get('cash-forms', CashFormsIndex::class)->name('cash-forms.index');
        Route::get('cash-forms/{form}/reconcile', CashFormReconcile::class)->name('cash-forms.reconcile');
        Route::get('cash-forms/{form}/export', CashFormExportController::class)->name('cash-forms.export');
        Route::get('cheques', ChequesIndex::class)->name('cheques.index');
        Route::get('shops/{shop}', ShopShow::class)->name('shops.show');
        Route::get('reports', ReportsIndex::class)->name('reports.index');
        Route::get('reports/collection-summary', CollectionSummaryReportController::class)->name('reports.collection-summary');
        Route::get('reports/credit', CreditReportController::class)->name('reports.credit');
        Route::get('reports/cheques', ChequeReportController::class)->name('reports.cheques');
        Route::get('reports/purchasing', PurchasingReportController::class)->name('reports.purchasing');
        Route::get('reports/vehicle-expenses', VehicleExpenseReportController::class)->name('reports.vehicle-expenses');
        Route::get('reports/claims', ClaimsReportController::class)->name('reports.claims');
        Route::get('reports/statutory-payments', StatutoryPaymentReportController::class)->name('reports.statutory-payments');
        Route::get('reports/tax-payments', TaxPaymentReportController::class)->name('reports.tax-payments');
        Route::get('reports/distribution-expenses', DistributionExpenseReportController::class)->name('reports.distribution-expenses');
    });
});

require __DIR__.'/auth.php';
