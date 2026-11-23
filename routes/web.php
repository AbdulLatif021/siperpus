<?php

use App\Http\Controllers\AccessControlController;
use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\BookCopyController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LoanController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\MemberPortalController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::get('/', DashboardController::class)
        ->middleware('role:admin,petugas,anggota')
        ->name('dashboard');

    Route::prefix('catalog')
        ->name('catalog.')
        ->middleware(['role:anggota', 'permission:catalog.view'])
        ->controller(MemberPortalController::class)
        ->group(function (): void {
            Route::get('/', 'catalog')->name('index');
            Route::get('/{book}', 'showBook')->name('show');
        });

    Route::prefix('my/loans')
        ->name('member.loans.')
        ->middleware(['role:anggota', 'permission:loans.view-own'])
        ->controller(MemberPortalController::class)
        ->group(function (): void {
            Route::get('/', 'loans')->name('index');
            Route::get('/{loan}', 'showLoan')->name('show');
        });

    Route::middleware('role:admin')->group(function (): void {
        Route::resource('categories', CategoryController::class)->except('show');
        Route::resource('users', UserController::class)->except('show');
        Route::get('access', [AccessControlController::class, 'index'])->name('access.index');
        Route::put('access/roles/{role}', [AccessControlController::class, 'update'])->name('access.roles.update');
    });

    Route::middleware(['role:admin,petugas', 'permission:books.manage'])
        ->resource('books', BookController::class);

    Route::middleware(['role:admin,petugas', 'permission:copies.manage'])
        ->resource('copies', BookCopyController::class)->except('show');

    Route::middleware(['role:admin,petugas', 'permission:members.manage'])
        ->resource('members', MemberController::class);

    Route::middleware(['role:admin,petugas', 'permission:loans.manage'])
        ->resource('loans', LoanController::class)->only(['index', 'create', 'store', 'show']);

    Route::middleware(['role:admin,petugas', 'permission:returns.manage'])->group(function (): void {
        Route::get('returns', [ReturnController::class, 'index'])->name('returns.index');
        Route::get('returns/create', [ReturnController::class, 'create'])->name('returns.create');
        Route::post('returns', [ReturnController::class, 'store'])->name('returns.store');
        Route::get('returns/{loanReturn}', [ReturnController::class, 'show'])->name('returns.show');
    });
});
