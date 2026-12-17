<?php

use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminUserController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\FinanceCategoryController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\FinanceHistoryController;
use App\Http\Controllers\FinanceImportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\HrEmployeeController;
use App\Http\Controllers\HrPayrollController;
use App\Http\Controllers\ModulePlaceholderController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])
        ->middleware('throttle:6,1')
        ->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
        Route::get('/pengguna', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [AdminUserController::class, 'store'])->name('users.store');
    });

    Route::middleware('role:finance')->prefix('keuangan')->name('finance.')->group(function () {
        Route::get('/', [FinanceController::class, 'index'])->name('index');
        Route::get('/riwayat', [FinanceHistoryController::class, 'index'])->name('history');
        Route::get('/riwayat/pdf', [FinanceHistoryController::class, 'pdf'])->name('history.pdf');
        Route::get('/riwayat/excel', [FinanceHistoryController::class, 'excel'])->name('history.excel');

        Route::get('/impor', [FinanceImportController::class, 'index'])->name('import.index');
        Route::post('/impor', [FinanceImportController::class, 'preview'])->name('import.preview');
        Route::post('/impor/simpan', [FinanceImportController::class, 'store'])->name('import.store');
        Route::post('/impor/batal', [FinanceImportController::class, 'discard'])->name('import.discard');
        Route::get('/impor/{source}/ubah', [FinanceImportController::class, 'edit'])->name('import.edit');
        Route::post('/impor/{source}/ubah', [FinanceImportController::class, 'update'])->name('import.update');
        Route::get('/transaksi/create', [FinanceController::class, 'create'])->name('create');
        Route::post('/transaksi', [FinanceController::class, 'store'])->name('store');
        Route::get('/transaksi/{transaction}/edit', [FinanceController::class, 'edit'])->name('edit');
        Route::get('/transaksi/{transaction}/bukti', [FinanceController::class, 'proof'])->name('proof');
        Route::put('/transaksi/{transaction}', [FinanceController::class, 'update'])->name('update');

        Route::get('/kategori', [FinanceCategoryController::class, 'index'])->name('categories.index');
        Route::post('/kategori', [FinanceCategoryController::class, 'store'])->name('categories.store');
        Route::patch('/kategori/{category}', [FinanceCategoryController::class, 'update'])->name('categories.update');
        Route::delete('/kategori/{category}', [FinanceCategoryController::class, 'destroy'])->name('categories.destroy');
    });

    Route::middleware('role:hr')->prefix('hr')->name('hr.')->group(function () {
        Route::get('/', [HrEmployeeController::class, 'dashboard'])->name('dashboard');
        Route::post('/absensi/{employee}', [HrEmployeeController::class, 'saveAttendance'])->name('attendance.store');
        Route::get('/karyawan', [HrEmployeeController::class, 'index'])->name('employees.index');
        Route::post('/karyawan', [HrEmployeeController::class, 'store'])->name('employees.store');
        Route::patch('/karyawan/{employee}', [HrEmployeeController::class, 'update'])->name('employees.update');
        Route::get('/penggajian', [HrPayrollController::class, 'index'])->name('payroll.index');
        Route::get('/penggajian/kalender', [HrPayrollController::class, 'calendar'])->name('payroll.calendar');
        Route::get('/penggajian/{employee}', [HrPayrollController::class, 'show'])->name('payroll.show');
        Route::post('/penggajian/{employee}/absensi', [HrPayrollController::class, 'attendanceStore'])->name('payroll.attendance');
        Route::post('/penggajian/{employee}/kasbon', [HrPayrollController::class, 'advanceStore'])->name('payroll.advance');
        Route::get('/penggajian/{employee}/slip/{reference}', [HrPayrollController::class, 'slip'])->whereUuid('reference')->name('payroll.slip');
        Route::post('/penggajian/{employee}', [HrPayrollController::class, 'store'])->name('payroll.store');
    });

    Route::middleware('role:operations')->prefix('operasional')->name('operations.')->group(function () {
        Route::get('/', [ModulePlaceholderController::class, 'operations'])->name('dashboard');
    });
});
