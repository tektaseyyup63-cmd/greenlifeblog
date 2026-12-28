<?php

use App\Http\Middleware\AuthenticateApiToken;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::middleware(AuthenticateApiToken::class)->get('/user', function (Request $request) {
    return $request->user()->only(['id', 'name', 'username', 'email', 'role']);
});
