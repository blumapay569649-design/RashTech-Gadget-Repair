<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\CustomerPasswordSetupController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BranchController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Portal;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RepairController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\RequestController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\TransactionController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Home: send each role to its own start page
Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return redirect()->route('login');
    }

    return redirect()->route($request->user()->isCustomer() ? 'portal.home' : 'dashboard');
})->name('home');

// Guests: log in and forgot password (customer accounts are made by staff on the Customers page)
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login']);
    Route::get('/login/2fa', [LoginController::class, 'showTwoFactor'])->name('login.2fa');
    Route::post('/login/2fa', [LoginController::class, 'verifyTwoFactor']);
    Route::get('/forgot-password', [ForgotPasswordController::class, 'show'])->name('password.request');
    Route::post('/forgot-password', [ForgotPasswordController::class, 'sendCode'])->name('password.email');
    Route::post('/forgot-password/verify', [ForgotPasswordController::class, 'verifyCode'])->name('password.verify');
    Route::post('/forgot-password/reset', [ForgotPasswordController::class, 'reset'])->name('password.update');
    Route::get('/forgot-password/restart', [ForgotPasswordController::class, 'restart'])->name('password.restart');
    Route::get('/set-password/{token}', [CustomerPasswordSetupController::class, 'show'])->name('password.setup');
    Route::post('/set-password', [CustomerPasswordSetupController::class, 'update'])->name('password.setup.store');
    Route::view('/account-deleted', 'auth.deleted')->name('account.deleted');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::get('/avatars/{user}', [ProfileController::class, 'avatar'])->name('avatar.show');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    Route::post('/profile/2fa/enable', [ProfileController::class, 'enableTwoFactor'])->name('profile.2fa.enable');
    Route::post('/profile/2fa/verify', [ProfileController::class, 'verifyTwoFactor'])->name('profile.2fa.verify');
    Route::post('/profile/2fa/disable', [ProfileController::class, 'disableTwoFactor'])->name('profile.2fa.disable');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    // Feedback for all users
    Route::get('/feedbacks', [FeedbackController::class, 'index'])->name('feedbacks.index');
    Route::get('/feedbacks/create', [FeedbackController::class, 'create'])->name('feedbacks.create');
    Route::post('/feedbacks', [FeedbackController::class, 'store'])->name('feedbacks.store');
    Route::get('/feedbacks/{feedback}', [FeedbackController::class, 'show'])->name('feedbacks.show');
    Route::put('/feedbacks/{feedback}/reply', [FeedbackController::class, 'reply'])->name('feedbacks.reply');
    Route::put('/feedbacks/{feedback}/acknowledge', [FeedbackController::class, 'acknowledge'])->name('feedbacks.acknowledge');

    Route::get('/audit', [AuditLogController::class, 'index'])->name('audit.index');
});

// Owner and employees
Route::middleware(['auth', 'role:owner,employee'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Customers
    Route::get('/customers', [CustomerController::class, 'index'])->name('customers.index');
    Route::post('/customers', [CustomerController::class, 'store'])->name('customers.store');
    Route::put('/customers/{customer}', [CustomerController::class, 'update'])->name('customers.update');
    Route::delete('/customers/{customer}', [CustomerController::class, 'destroy'])->name('customers.destroy')->middleware('role:owner');
    Route::get('/customers/{customer}/history', [CustomerController::class, 'history'])->name('customers.history');

    // Repairs
    Route::get('/repairs', [RepairController::class, 'index'])->name('repairs.index');
    Route::get('/repairs/create', [RepairController::class, 'create'])->name('repairs.create');
    Route::get('/repairs/workload', [RepairController::class, 'workload'])->name('repairs.workload');
    Route::get('/repairs/queue', [RepairController::class, 'queue'])->name('repairs.queue');
    Route::post('/repairs', [RepairController::class, 'store'])->name('repairs.store');
    Route::get('/repairs/{repair}', [RepairController::class, 'show'])->name('repairs.show');
    Route::get('/repairs/{repair}/print', [RepairController::class, 'print'])->name('repairs.print');
    Route::post('/repairs/{repair}/advance', [RepairController::class, 'advance'])->name('repairs.advance');
    Route::post('/repairs/{repair}/assign', [RepairController::class, 'assign'])->name('repairs.assign');
    Route::put('/repairs/{repair}/estimate', [RepairController::class, 'estimate'])->name('repairs.estimate');
    Route::put('/repairs/{repair}/labor', [RepairController::class, 'setLaborCost'])->name('repairs.labor');
    Route::post('/repairs/{repair}/parts', [RepairController::class, 'addPart'])->name('repairs.parts.store');
    Route::delete('/repairs/{repair}', [RepairController::class, 'destroy'])->name('repairs.destroy');

    // Inventory
    Route::get('/inventory', [InventoryController::class, 'index'])->name('inventory.index');
    Route::post('/inventory', [InventoryController::class, 'store'])->name('inventory.store');
    Route::put('/inventory/{part}', [InventoryController::class, 'update'])->name('inventory.update');
    Route::post('/inventory/move', [InventoryController::class, 'move'])->name('inventory.move');
    Route::delete('/inventory/{part}', [InventoryController::class, 'destroy'])->name('inventory.destroy')->middleware('role:owner');

    // Suppliers
    Route::get('/suppliers', [SupplierController::class, 'index'])->name('suppliers.index');
    Route::post('/suppliers', [SupplierController::class, 'store'])->name('suppliers.store');
    Route::get('/suppliers/{supplier}', [SupplierController::class, 'show'])->name('suppliers.show');
    Route::put('/suppliers/{supplier}', [SupplierController::class, 'update'])->name('suppliers.update');
    Route::post('/suppliers/{supplier}/toggle', [SupplierController::class, 'toggle'])->name('suppliers.toggle');
    Route::post('/suppliers/{supplier}/archive', [SupplierController::class, 'archive'])->name('suppliers.archive')->middleware('role:owner');
    Route::post('/suppliers/{supplier}/restore', [SupplierController::class, 'restore'])->name('suppliers.restore')->middleware('role:owner');

    // Payments and transactions
    Route::get('/payments/create', [PaymentController::class, 'create'])->name('payments.create');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store');
    Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index');
    Route::get('/transactions/{transaction}', [TransactionController::class, 'show'])->name('transactions.show');

    // Customer requests (bookings, warranty claims, GCash references)
    Route::post('/requests/bookings/{booking}/confirm', [RequestController::class, 'confirmBooking'])->name('requests.bookings.confirm');
    Route::post('/requests/bookings/{booking}/decline', [RequestController::class, 'declineBooking'])->name('requests.bookings.decline');
    Route::delete('/requests/bookings/{booking}', [RequestController::class, 'closeBooking'])->name('requests.bookings.close');
    Route::delete('/requests/cancellations/{cancellation}', [RequestController::class, 'closeCancellation'])->name('requests.cancellations.close');
    Route::post('/requests/cancellations/{cancellation}/approve', [RequestController::class, 'approveCancellation'])->name('requests.cancellations.approve')->middleware('role:owner');
    Route::post('/requests/cancellations/{cancellation}/decline', [RequestController::class, 'declineCancellation'])->name('requests.cancellations.decline')->middleware('role:owner');
    Route::post('/requests/claims/{claim}/approve', [RequestController::class, 'approveClaim'])->name('requests.claims.approve');
    Route::get('/requests/claims', [RequestController::class, 'claims'])->name('requests.claims.index');
    Route::post('/requests/claims/{claim}/reject', [RequestController::class, 'rejectClaim'])->name('requests.claims.reject');
    Route::post('/requests/claims/{claim}/rma', [RequestController::class, 'setRma'])->name('requests.claims.rma');
    Route::post('/requests/references/{reference}/reject', [RequestController::class, 'rejectReference'])->name('requests.references.reject');
});

// Owner only
Route::middleware(['auth', 'role:owner'])->group(function () {
    Route::post('/branch-filter', function (Request $request) {
        session(['branch_filter' => $request->input('branch_id') ?: null]);

        return back();
    })->name('branch.filter');

    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/branches', [BranchController::class, 'index'])->name('branches.index');
    Route::post('/branches', [BranchController::class, 'store'])->name('branches.store');
    Route::put('/branches/{branch}', [BranchController::class, 'update'])->name('branches.update');
    Route::delete('/branches/{branch}', [BranchController::class, 'destroy'])->name('branches.destroy');
    Route::post('/branches/{branch}/restore', [BranchController::class, 'restore'])->name('branches.restore')->withTrashed();

    Route::get('/services', [ServiceController::class, 'index'])->name('services.index');
    Route::post('/services', [ServiceController::class, 'store'])->name('services.store');
    Route::post('/services/catalog', [ServiceController::class, 'storeService'])->name('services.catalog.store');
    Route::put('/services/catalog/{service}', [ServiceController::class, 'updateService'])->name('services.catalog.update');
    Route::delete('/services/catalog/{service}', [ServiceController::class, 'destroyService'])->name('services.catalog.destroy');
    Route::put('/services/prices/{price}', [ServiceController::class, 'update'])->name('services.update');
    Route::delete('/services/prices/{price}', [ServiceController::class, 'destroy'])->name('services.destroy');

    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store');
    Route::put('/accounts/{account}', [AccountController::class, 'update'])->name('accounts.update');
    Route::post('/accounts/{account}/toggle', [AccountController::class, 'toggle'])->name('accounts.toggle');
    Route::post('/accounts/{account}/reset', [AccountController::class, 'resetPassword'])->name('accounts.reset');
    Route::delete('/accounts/{account}', [AccountController::class, 'destroy'])->name('accounts.destroy');
    Route::post('/accounts/{account}/restore', [AccountController::class, 'restore'])->name('accounts.restore')->withTrashed();
});

// Customer portal
Route::middleware(['auth', 'role:customer'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', [Portal\HomeController::class, 'index'])->name('home');
    Route::get('/book', [Portal\BookingController::class, 'create'])->name('book');
    Route::post('/book', [Portal\BookingController::class, 'store'])->name('book.store');
    Route::post('/book/{booking}/cancel', [Portal\BookingController::class, 'cancel'])->name('book.cancel');
    Route::get('/repairs', [Portal\RepairController::class, 'index'])->name('repairs');
    Route::post('/repairs/{repair}/cancel', [Portal\RepairController::class, 'cancelRequest'])->name('repairs.cancel');
    Route::get('/payments', [Portal\PaymentController::class, 'index'])->name('payments');
    Route::post('/payments/reference', [Portal\PaymentController::class, 'reference'])->name('payments.reference');
    Route::get('/warranty', [Portal\WarrantyController::class, 'index'])->name('warranty');
    Route::post('/warranty', [Portal\WarrantyController::class, 'store'])->name('warranty.store');
});
