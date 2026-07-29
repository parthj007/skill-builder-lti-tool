<?php

use App\Http\Controllers\CourseController;
use App\Http\Controllers\Lti\LtiJwksController;
use App\Http\Controllers\Lti\LtiLaunchController;
use App\Http\Controllers\Lti\LtiLoginController;
use App\Http\Controllers\Lti\LtiServiceController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/lti/services');

// LTI endpoints stay public: they are hit by the platform / mid-flow browser
// redirects, and the launch endpoint itself is what creates the session.
Route::get('lti/jwks', LtiJwksController::class)->name('lti.jwks');
Route::match(['get', 'post'], 'lti/login', LtiLoginController::class)->name('lti.login');
Route::match(['get', 'post'], 'lti/launch/{course?}', LtiLaunchController::class)->name('lti.launch');
Route::get('lti/deep-link', [\App\Http\Controllers\DeepLinkController::class, 'picker'])->name('lti.deep-link');
Route::post('lti/deep-link', [\App\Http\Controllers\DeepLinkController::class, 'respond'])->name('lti.deep-link.respond');

// LTI services dashboard: demonstrates/tests each service and shows tool <-> platform
// configuration. Stays public for the same reason as the endpoints above -- an admin
// needs to see the tool's login/launch/JWKS URLs before any launch has ever happened.
Route::prefix('lti/services')->name('lti.services.')->group(function (): void {
    Route::get('/', [LtiServiceController::class, 'index'])->name('index');
    Route::get('config', [LtiServiceController::class, 'config'])->name('config');
    Route::get('launch', [LtiServiceController::class, 'launch'])->name('launch');
    Route::get('deep-linking', [LtiServiceController::class, 'deepLinking'])->name('deep-linking');
    Route::get('roster', [LtiServiceController::class, 'roster'])->name('roster');
    Route::post('roster/fetch', [LtiServiceController::class, 'rosterFetch'])->name('roster.fetch');
    Route::get('grades', [LtiServiceController::class, 'grades'])->name('grades');
    Route::post('grades/line-items', [LtiServiceController::class, 'gradesLineItems'])->name('grades.line-items');
    Route::post('grades/score', [LtiServiceController::class, 'gradesScore'])->name('grades.score');
    Route::get('groups', [LtiServiceController::class, 'groups'])->name('groups');
    Route::post('groups/fetch', [LtiServiceController::class, 'groupsFetch'])->name('groups.fetch');
    Route::get('tool-settings', [LtiServiceController::class, 'toolSettings'])->name('tool-settings');
    Route::post('tool-settings/fetch', [LtiServiceController::class, 'toolSettingsFetch'])->name('tool-settings.fetch');
    Route::post('tool-settings/save', [LtiServiceController::class, 'toolSettingsSave'])->name('tool-settings.save');
    Route::get('keys', [LtiServiceController::class, 'keys'])->name('keys');
    Route::post('platforms', [LtiServiceController::class, 'storePlatform'])->name('platforms.store');
    Route::delete('platforms/{id}', [LtiServiceController::class, 'deletePlatform'])->name('platforms.delete');
});

Route::view('login', 'auth.login')->name('login');
Route::get('courses', [CourseController::class, 'index'])->name('courses.index');

Route::middleware('auth')->group(function (): void {
    Route::post('logout', function (Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    })->name('logout');

    Route::controller(CourseController::class)->group(function (): void {
        Route::get('courses/{course:slug}', 'show')->name('courses.show');
        Route::post('courses/{course:slug}/complete', 'complete')->name('courses.complete');
    });
});
