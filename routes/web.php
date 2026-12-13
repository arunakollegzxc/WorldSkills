<?php

use App\Http\Controllers\OrganizerAuthController as Auth;
use App\Http\Controllers\OrganizerController as Admin;
use App\Http\Middleware\OrganizerAccess;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect('/events'));
Route::get('/login', [Auth::class, 'form'])->name('login');
Route::post('/login', [Auth::class, 'login'])->middleware('throttle:10,1');
Route::post('/logout', [Auth::class, 'logout']);
Route::middleware(OrganizerAccess::class)->group(function () {
    Route::get('/events', [Admin::class, 'index']);
    Route::get('/events/create', [Admin::class, 'eventForm']);
    Route::post('/events', [Admin::class, 'saveEvent']);
    Route::get('/events/{event}', [Admin::class, 'show'])->whereNumber('event');
    Route::get('/events/{event}/edit', [Admin::class, 'eventForm']);
    Route::put('/events/{event}', [Admin::class, 'saveEvent']);
    Route::get('/events/{event}/reports', [Admin::class, 'report']);
    Route::get('/events/{event}/{kind}/create', [Admin::class, 'resourceForm']);
    Route::post('/events/{event}/{kind}', [Admin::class, 'saveResource']);
    Route::get('/events/{event}/{kind}/{id}/edit', [Admin::class, 'resourceForm']);
    Route::put('/events/{event}/{kind}/{id}', [Admin::class, 'saveResource']);
});
