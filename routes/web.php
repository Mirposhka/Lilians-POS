<?php

use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\PurchaseDetailController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SaleController;
use App\Http\Controllers\SaleDetailController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('role:1')->group(function () {
        Route::get('/categories/data', [CategoryController::class, 'data'])->name('categories.data');
        Route::resource('/categories', CategoryController::class)->except('create', 'edit');

        Route::get('/products/data', [ProductController::class, 'data'])->name('products.data');
        Route::post('/products/delete-selected', [ProductController::class, 'deleteSelected'])->name('products.delete_selected');
        Route::post('/products/print-barcode', [ProductController::class, 'printBarcode'])->name('products.print_barcode');
        Route::resource('/products', ProductController::class)->except('create', 'edit');

        Route::get('/members/data', [MemberController::class, 'data'])->name('members.data');
        Route::post('/members/print-cards', [MemberController::class, 'printCards'])->name('members.print_cards');
        Route::resource('/members', MemberController::class)->except('create', 'edit');

        Route::get('/suppliers/data', [SupplierController::class, 'data'])->name('suppliers.data');
        Route::resource('/suppliers', SupplierController::class)->except('create', 'edit');

        Route::get('/expenses/data', [ExpenseController::class, 'data'])->name('expenses.data');
        Route::resource('/expenses', ExpenseController::class)->except('create', 'edit');

        Route::get('/purchases/data', [PurchaseController::class, 'data'])->name('purchases.data');
        Route::get('/purchases/{supplier}/create', [PurchaseController::class, 'create'])->name('purchases.create');
        Route::resource('/purchases', PurchaseController::class)->except('create', 'edit', 'update');

        Route::get('/purchase-details/{id}/data', [PurchaseDetailController::class, 'data'])->name('purchase_details.data');
        Route::get('/purchase-details/load-form/{discount}/{total}', [PurchaseDetailController::class, 'loadForm'])->name('purchase_details.load_form');
        Route::delete('/purchase-details/cancel', [PurchaseController::class, 'cancel'])->name('purchase_details.cancel');
        Route::resource('/purchase-details', PurchaseDetailController::class)
            ->names('purchase_details')
            ->parameters(['purchase-details' => 'id'])
            ->except('create', 'show', 'edit');

        Route::get('/sales/data', [SaleController::class, 'data'])->name('sales.data');
        Route::get('/sales', [SaleController::class, 'index'])->name('sales.index');
        Route::get('/sales/{id}', [SaleController::class, 'show'])->name('sales.show');
        Route::delete('/sales/{id}', [SaleController::class, 'destroy'])->name('sales.destroy');

        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/data/{startDate}/{endDate}', [ReportController::class, 'data'])->name('reports.data');
        Route::get('/reports/pdf/{startDate}/{endDate}', [ReportController::class, 'exportPdf'])->name('reports.export_pdf');

        Route::get('/users/data', [UserController::class, 'data'])->name('users.data');
        Route::resource('/users', UserController::class)->except('create', 'edit');

        Route::get('/settings', [SettingController::class, 'index'])->name('settings.index');
        Route::get('/settings/first', [SettingController::class, 'show'])->name('settings.show');
        Route::post('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    Route::middleware('role:1,2')->group(function () {
        Route::get('/pos/new', [SaleController::class, 'create'])->name('pos.new');
        Route::post('/pos/save', [SaleController::class, 'store'])->name('pos.save');
        Route::delete('/pos/cancel', [SaleController::class, 'cancel'])->name('pos.cancel');
        Route::get('/pos/complete', [SaleController::class, 'complete'])->name('pos.complete');
        Route::get('/pos/receipt', [SaleController::class, 'receipt'])->name('pos.receipt');
        Route::get('/pos/invoice-pdf', [SaleController::class, 'invoicePdf'])->name('pos.invoice_pdf');

        Route::get('/pos/{id}/data', [SaleDetailController::class, 'data'])->name('pos.data');
        Route::get('/pos/load-form/{discount}/{total}/{received}', [SaleDetailController::class, 'loadForm'])->name('pos.load_form');
        Route::resource('/pos', SaleDetailController::class)
            ->parameters(['pos' => 'id'])
            ->except('create', 'show', 'edit');

        Route::get('/profile', [UserController::class, 'profile'])->name('users.profile');
        Route::post('/profile', [UserController::class, 'updateProfile'])->name('users.update_profile');
    });
});
