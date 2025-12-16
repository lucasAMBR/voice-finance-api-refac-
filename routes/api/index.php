<?php

use Illuminate\Support\Facades\Route;

Route::prefix('auth')->middleware('api')->group(base_path('routes/api/auth.php'));
