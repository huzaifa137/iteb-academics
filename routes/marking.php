<?php

use App\Http\Controllers\MarkingCenterController;
use App\Http\Controllers\MarksEntryController;
use App\Http\Middleware\MarkingAuth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Marking Center  (loaded from routes/web.php)
|--------------------------------------------------------------------------
*/

// Marks entry is limited by the role's marks-entry rights.
Route::middleware([MarkingAuth::class])->prefix('marks-entry')->controller(MarksEntryController::class)->group(function () {
    Route::get('/', 'index')->name('marks.entry');
    Route::get('/students', 'students')->name('marks.entry.students');
    Route::post('/save', 'save')->name('marks.entry.save');
    Route::post('/fill-zero', 'fillZero')->name('marks.entry.fillzero');
});

// Tracking center, set-up, malpractice, and borderline use role-assigned rights.
Route::middleware([MarkingAuth::class])->prefix('marking')->controller(MarkingCenterController::class)->group(function () {
    Route::get('/tracking', 'tracking')->name('marking.tracking');
    Route::get('/tracking/data', 'trackingData')->name('marking.tracking.data');
    Route::get('/tracking/missing-marks', 'trackingMissingMarks')->name('marking.tracking.missing-marks');

    Route::get('/setup', 'setup')->name('marking.setup');
    Route::post('/setup/save', 'setupSave')->name('marking.setup.save');
    Route::post('/setup/apply-all', 'applySetupToAllSubjects')->name('marking.setup.apply-all');
    Route::post('/setup/assign', 'assignSave')->name('marking.setup.assign');
    Route::post('/setup/copy', 'copySetup')->name('marking.setup.copy');

    Route::get('/malpractice', 'malpractice')->name('marking.malpractice');
    Route::post('/malpractice/flag', 'malpracticeFlag')->name('marking.malpractice.flag');
    Route::post('/malpractice/{id}/revoke', 'malpracticeRevoke')->whereNumber('id')->name('marking.malpractice.revoke');

    Route::get('/borderline', 'borderline')->name('marking.borderline');
    Route::post('/borderline/preview', 'borderlinePreview')->name('marking.borderline.preview');
    Route::post('/borderline/store', 'borderlineStore')->name('marking.borderline.store');
    Route::post('/borderline/apply', 'borderlineApply')->name('marking.borderline.apply');
    Route::post('/borderline/{id}/toggle', 'borderlineToggle')->whereNumber('id')->name('marking.borderline.toggle');
    Route::post('/borderline/{id}/delete', 'borderlineDelete')->whereNumber('id')->name('marking.borderline.delete');
});
