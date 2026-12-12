<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\LeaveTypeController;
use App\Http\Controllers\LeaveController;
use App\Http\Controllers\LeaveBalanceController;
use App\Http\Controllers\ExpenseCategoryController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ExpenseController;
use App\Http\Controllers\IncomeCategoryController;
use App\Http\Controllers\IncomeController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\BankAccountController;
use App\Http\Controllers\EmployeeDashboardController;
use App\Http\Controllers\NoticeController;
use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AdvanceSalaryController;
use App\Http\Controllers\EmployeeLoanController;
use App\Http\Controllers\PaymentReminderController;


/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {

    return redirect()->route('login');

});

// Interface language switch (English / Bangla)
Route::post('/locale/{locale}', [\App\Http\Controllers\LocaleController::class, 'update'])
    ->name('locale.switch');

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth'])->group(function () {

    // Called quietly by the page every few minutes: keeps the session alive and hands back a fresh form token.
    Route::get('/keep-alive', fn () => response()->json(['token' => csrf_token()]))
        ->name('keep-alive');


    // Main Dashboard

    Route::get('/dashboard',
        [DashboardController::class, 'index']
    )->middleware('role:super_admin,admin')->name('dashboard');

    // Employee Dashboard

    Route::get('/employee/dashboard',
        [EmployeeDashboardController::class, 'index']
    )->name('employee.dashboard');

    // Profile

    Route::get('/profile',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::patch('/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::delete('/profile',
        [ProfileController::class, 'destroy']
    )->name('profile.destroy');

});

/*
|--------------------------------------------------------------------------
| Super Admin Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:super_admin'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Activity Logs (Super Admin only)
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'activity-logs',
        ActivityLogController::class
    )->only(['index']);

    Route::get('employees/{employee}/nid-copy', [\App\Http\Controllers\EmployeeController::class, 'nidCopy'])
        ->name('employees.nid-copy');

});

/*
|--------------------------------------------------------------------------
| Management Routes (Super Admin + Admin + HR)
| HR: people modules only (employees, attendance, leaves, notices).
| Finance modules are nested below and stay Super Admin + Admin only.
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:super_admin,admin,hr'])->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Departments
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'departments',
        DepartmentController::class
    );

    /*
    |--------------------------------------------------------------------------
    | Employees
    |--------------------------------------------------------------------------
    */

    // ID cards (generated from the team member profile). Must come before the resource routes.
    Route::get('employees/id-cards', [EmployeeController::class, 'idCards'])
        ->name('employees.id-cards');
    Route::get('employees/{employee}/id-card', [EmployeeController::class, 'idCard'])
        ->name('employees.id-card');

    Route::resource(
        'employees',
        EmployeeController::class
    );

    /*
    |--------------------------------------------------------------------------
    | Attendance
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'attendances',
        AttendanceController::class
    );

    /*
    |--------------------------------------------------------------------------
    | Leave Types
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'leave-types',
        LeaveTypeController::class
    );

    /*
    |--------------------------------------------------------------------------
    | Leaves
    |--------------------------------------------------------------------------
    */

    // Laravel singularises "leaves" to "leaf", which breaks route-model binding.
    Route::resource(
        'leaves',
        LeaveController::class
    )->parameters(['leaves' => 'leave']);

    Route::post(
        '/leaves/{leave}/approve',
        [LeaveController::class, 'approve']
    )->name('leaves.approve');

    Route::post(
        '/leaves/{leave}/reject',
        [LeaveController::class, 'reject']
    )->name('leaves.reject');

    /*
    |--------------------------------------------------------------------------
    | Leave Balance
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/leave-balances',
        [LeaveBalanceController::class, 'index']
    )->name('leave-balances.index');

    Route::get(
        '/leave-balances/{employee}',
        [LeaveBalanceController::class, 'show']
    )->name('leave-balances.show');

    // Finance (no HR access)
    Route::middleware('role:super_admin,admin')->group(function () {

        /*
        |--------------------------------------------------------------------------
        | Expenses
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'expense-categories',
            ExpenseCategoryController::class
        );

        Route::resource(
            'expenses',
            ExpenseController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Income
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'income-categories',
            IncomeCategoryController::class
        );

        Route::resource(
            'incomes',
            IncomeController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Payroll
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/payrolls/employee/{employee}',
            [PayrollController::class, 'employeeSalary']
        )->name('payrolls.employee.salary');

        // AJAX Payroll Calculator
        Route::get(
            '/payrolls/calculate',
            [PayrollController::class, 'calculate']
        )->name('payrolls.calculate');

        // All salary slips of one month, one per printed page
        Route::get('/payrolls/slips', [PayrollController::class, 'slips'])
            ->name('payrolls.slips');

        Route::resource(
            'payrolls',
            PayrollController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Advance Salary
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'advance-salaries',
            AdvanceSalaryController::class
        );

        /*
        |--------------------------------------------------------------------------
        | Employee Loans
        |--------------------------------------------------------------------------
        */

        Route::post('employee-loans/{employee_loan}/skip', [EmployeeLoanController::class, 'skipMonth'])
            ->name('employee-loans.skip');
        Route::delete('employee-loans/{employee_loan}/skips/{skip}', [EmployeeLoanController::class, 'undoSkip'])
            ->name('employee-loans.skip.undo');

        Route::resource(
            'employee-loans',
            EmployeeLoanController::class
        );

            /*
        |--------------------------------------------------------------------------
        | Bank Accounts
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'bank-accounts',
            BankAccountController::class
        );

        // Money moved between our own accounts (bank -> cash in hand ...)
        Route::resource('fund-transfers', \App\Http\Controllers\FundTransferController::class)
            ->except(['show']);

        /*
        |--------------------------------------------------------------------------
        | Payment Reminders
        |--------------------------------------------------------------------------
        */

        Route::post('/payment-reminders/{payment_reminder}/paid', [PaymentReminderController::class, 'paid'])
            ->name('payment-reminders.paid');

        Route::resource('payment-reminders', PaymentReminderController::class)->except(['show']);

    });

    /*
    |--------------------------------------------------------------------------
    | Notices
    |--------------------------------------------------------------------------
    */

    Route::resource(
        'notices',
        NoticeController::class
    );

});

/*
|--------------------------------------------------------------------------
| Assets, Inventory, Reports (Super Admin + Admin)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:super_admin,admin'])->group(function () {

    Route::resource('assets', \App\Http\Controllers\AssetController::class)->except(['show']);

    Route::post('/inventory-items/{inventory_item}/move', [\App\Http\Controllers\InventoryItemController::class, 'move'])
        ->name('inventory-items.move');
    Route::resource('inventory-items', \App\Http\Controllers\InventoryItemController::class);

    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/', [\App\Http\Controllers\ReportController::class, 'index'])->name('index');
        Route::get('/finance', [\App\Http\Controllers\ReportController::class, 'finance'])->name('finance');
        Route::get('/attendance', [\App\Http\Controllers\ReportController::class, 'attendance'])->name('attendance');
        Route::get('/payroll', [\App\Http\Controllers\ReportController::class, 'payroll'])->name('payroll');
        Route::get('/accounts-pdf', [\App\Http\Controllers\ReportController::class, 'accountsPdf'])->name('accounts.pdf');
        Route::post('/accounts-pdf/save-all', [\App\Http\Controllers\ReportController::class, 'saveAllAccounts'])->name('accounts.save-all');
        Route::get('/accounts-pdf/saved/{file}', [\App\Http\Controllers\ReportController::class, 'savedAccounts'])->name('accounts.saved');
    });
});

/*
|--------------------------------------------------------------------------
| Settings (Super Admin only)
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'role:super_admin'])->group(function () {
    Route::get('/settings', [\App\Http\Controllers\SettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [\App\Http\Controllers\SettingController::class, 'update'])->name('settings.update');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Employee Portal Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/portal.php';