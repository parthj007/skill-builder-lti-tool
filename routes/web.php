<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\Lti\LtiJwksController;
use App\Http\Controllers\Lti\LtiLaunchController;
use App\Http\Controllers\Lti\LtiLoginController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/courses');

// LTI endpoints stay public: they are hit by the platform / mid-flow browser
// redirects, and the launch endpoint itself is what creates the session.
Route::get('lti/jwks', LtiJwksController::class)->name('lti.jwks');
Route::match(['get', 'post'], 'lti/login', LtiLoginController::class)->name('lti.login');
Route::match(['get', 'post'], 'lti/launch/{course?}', LtiLaunchController::class)->name('lti.launch');

Route::view('login', 'auth.login')->name('login');

Route::middleware('auth')->group(function (): void {
    Route::post('logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::controller(CourseController::class)->group(function (): void {
        Route::get('courses', 'index')->name('courses.index');
        Route::get('courses/{course:slug}', 'show')->name('courses.show');
        Route::post('courses/{course:slug}/complete', 'complete')->name('courses.complete');
    });
});
