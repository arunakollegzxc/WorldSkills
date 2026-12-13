<?php

use App\Http\Controllers\AttendeeApiController as Api;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('/events', [Api::class, 'events']);
    Route::get('/organizers/{organizer}/events/{event}', [Api::class, 'detail']);
    Route::post('/login', [Api::class, 'login'])->middleware('throttle:30,1');
    Route::post('/logout', [Api::class, 'logout']);
    Route::get('/registrations', [Api::class, 'registrations']);
    Route::post('/organizers/{organizer}/events/{event}/registration', [Api::class, 'register']);
    Route::post('/organizers/{organizer}/events/{event}/ratings', [Api::class, 'eventRating']);
    Route::post('/sessions/{session}/ratings', [Api::class, 'sessionRating']);
});
