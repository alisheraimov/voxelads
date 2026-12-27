<?php

use App\Http\Controllers\AvatarController;
use App\Http\Controllers\ClickRedirectController;
use Illuminate\Support\Facades\Route;

Route::get('/c/{token}', ClickRedirectController::class)
    ->middleware('throttle:120,1')->name('clicks.redirect');

Route::get('/storage/avatars/{filename}', [AvatarController::class, 'show'])
    ->where('filename', '[A-Za-z0-9_-]+\.(?:jpg|jpeg|png|webp)')->name('avatars.show');

Route::get('/', function () {
    return response()->json([
        'name' => config('app.name'),
        'status' => 'ok',
    ]);
});
