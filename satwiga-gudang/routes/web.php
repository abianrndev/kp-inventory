<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return response()->json([
        'message' => 'Laravel berjalan dengan baik!',
        'timestamp' => now(),
        'app_name' => config('app.name')
    ]);
});

Route::get('/test-db', function () {
    try {
        $users = App\Models\User::count();
        return response()->json([
            'message' => 'Database terhubung!',
            'total_users' => $users
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'error' => 'Database error: ' . $e->getMessage()
        ]);
    }
});