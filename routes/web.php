<?php

use Illuminate\Support\Facades\Route;

// This project is a JSON API (routes/api.php). The root URL just says so,
// which is handy to check that the container is up: http://localhost:8080
Route::get('/', fn () => response()->json([
    'name' => config('app.name'),
    'message' => 'Library API is running. See docs/API.md.',
]));
