<?php

use App\Http\Controllers\Api\V1\AccessControlController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BookController;
use App\Http\Controllers\Api\V1\BookCopyController;
use App\Http\Controllers\Api\V1\CatalogController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\LoanController;
use App\Http\Controllers\Api\V1\MemberController;
use App\Http\Controllers\Api\V1\MemberLoanController;
use App\Http\Controllers\Api\V1\ReturnController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')
    ->name('v1.')
    ->group(function (): void {
        Route::post('auth/login', [AuthController::class, 'store'])
            ->middleware('throttle:6,1')
            ->name('auth.login');

        Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
            Route::post('auth/logout', [AuthController::class, 'destroy'])
                ->name('auth.logout');

            Route::get('dashboard', [DashboardController::class, 'show'])
                ->middleware('role:admin,petugas,anggota')
                ->name('dashboard.show');

            Route::middleware('role:admin')->group(function (): void {
                Route::apiResource('categories', CategoryController::class)
                    ->middleware('permission:categories.manage');
                Route::apiResource('users', UserController::class)
                    ->middleware('permission:users.manage');
                Route::get('access/roles', [AccessControlController::class, 'index'])
                    ->middleware('permission:permissions.manage')
                    ->name('access.roles.index');
                Route::put('access/roles/{role}', [AccessControlController::class, 'update'])
                    ->middleware('permission:permissions.manage')
                    ->name('access.roles.update');
            });

            Route::middleware('role:admin,petugas')->group(function (): void {
                Route::apiResource('books', BookController::class)
                    ->middleware('permission:books.manage');
                Route::apiResource('copies', BookCopyController::class)
                    ->middleware('permission:copies.manage');
                Route::apiResource('members', MemberController::class)
                    ->middleware('permission:members.manage');
                Route::apiResource('loans', LoanController::class)
                    ->only(['index', 'store', 'show'])
                    ->middleware('permission:loans.manage');
                Route::apiResource('returns', ReturnController::class)
                    ->only(['index', 'store', 'show'])
                    ->middleware('permission:returns.manage');
            });

            Route::prefix('catalog')
                ->name('catalog.')
                ->middleware(['role:admin,anggota', 'permission:catalog.view'])
                ->controller(CatalogController::class)
                ->group(function (): void {
                    Route::get('books', 'index')->name('books.index');
                    Route::get('books/{book}', 'show')->name('books.show');
                });

            Route::prefix('my/loans')
                ->name('member.loans.')
                ->middleware(['role:anggota', 'permission:loans.view-own'])
                ->controller(MemberLoanController::class)
                ->group(function (): void {
                    Route::get('/', 'index')->name('index');
                    Route::get('{loan}', 'show')->name('show');
                });
        });
    });
