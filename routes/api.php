<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookController;
use App\Http\Controllers\CartController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\Dashboard\OrderController as DashboardOrderController;
use App\Http\Controllers\Dashboard\ReportController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API routes
|--------------------------------------------------------------------------
| Every URL here starts with /api (added by Laravel automatically).
| Middleware used:
|   auth:sanctum   -> a valid "Authorization: Bearer <token>" is required (else 401)
|   role:borrower  -> only borrowers (else 403)
|   role:owner     -> only the library owner (else 403)
|   throttle:10,1  -> at most 10 login attempts per minute
| See docs/API.md for every endpoint in detail.
*/

// ---------- Public: no token needed ----------
Route::post('/register', [AuthController::class, 'register']);                    // US-01
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');  // US-02
Route::post('/owner/login', [AuthController::class, 'ownerLogin'])->middleware('throttle:10,1'); // US-03

// ---------- Any logged-in user (borrower or owner) ----------
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);   // US-02, US-03
    Route::get('/me', [AuthController::class, 'me']);


    // ---------- Borrower only (mobile app) ----------
    Route::middleware('role:borrower')->group(function () {




    });

    // ---------- Library owner only (dashboard) ----------
    Route::middleware('role:owner')->group(function () {

        Route::prefix('dashboard')->group(function () {

        });
    });
});
