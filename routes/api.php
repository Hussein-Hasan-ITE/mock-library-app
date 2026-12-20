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

    Route::get('/categories', [CategoryController::class, 'index']);                 // US-07
    Route::get('/categories/{category}/books', [CategoryController::class, 'books']); // US-07
    Route::get('/books', [BookController::class, 'index']);                          // US-08
    Route::get('/books/{book}', [BookController::class, 'show']);                    // US-09

    // ---------- Borrower only (mobile app) ----------
    Route::middleware('role:borrower')->group(function () {
        Route::put('/device-token', [AuthController::class, 'updateDeviceToken']); // US-14

        Route::get('/cart', [CartController::class, 'index']);                 // US-10
        Route::post('/cart', [CartController::class, 'store']);                // US-10
        Route::delete('/cart/{book}', [CartController::class, 'destroy']);     // US-10

        Route::get('/orders', [OrderController::class, 'index']);              // US-11
        Route::post('/orders', [OrderController::class, 'store']);             // US-10
        Route::get('/orders/{order}', [OrderController::class, 'show']);       // US-11

        Route::get('/favorites', [FavoriteController::class, 'index']);              // US-17
        Route::post('/favorites/{book}', [FavoriteController::class, 'store']);      // US-16
        Route::delete('/favorites/{book}', [FavoriteController::class, 'destroy']);  // US-16, US-17

        Route::get('/notifications', [NotificationController::class, 'index']);                  // US-14
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']); // US-14
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']); // US-14
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markAsRead']); // US-14
    });

    // ---------- Library owner only (dashboard) ----------
    Route::middleware('role:owner')->group(function () {
        Route::post('/categories', [CategoryController::class, 'store']); // US-05
        Route::post('/books', [BookController::class, 'store']);          // US-04
        Route::put('/books/{book}', [BookController::class, 'update']);   // US-06

        Route::prefix('dashboard')->group(function () {
            Route::get('/orders', [DashboardOrderController::class, 'index']);          // US-12
            Route::get('/orders/unseen', [DashboardOrderController::class, 'unseen']);  // US-15
            Route::get('/orders/{order}', [DashboardOrderController::class, 'show']);   // US-12, US-15
            Route::patch('/orders/{order}/status', [DashboardOrderController::class, 'updateStatus']);                 // US-12
            Route::patch('/orders/{order}/payment-status', [DashboardOrderController::class, 'updatePaymentStatus']); // US-12
            Route::post('/orders/{order}/books/{book}/return', [DashboardOrderController::class, 'returnBook']);      // US-13

            Route::get('/reports/borrowed-books', [ReportController::class, 'borrowedBooks']); // US-19
            Route::get('/reports/orders', [ReportController::class, 'orders']);                // US-20
        });
    });
});
