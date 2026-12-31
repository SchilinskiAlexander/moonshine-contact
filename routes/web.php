<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use SchilinskiAlexander\MoonShineContact\Http\Controllers\ContactController;

Route::middleware('web')->group(static function (): void {
    $path = trim((string) config('moonshine-contact.path', 'kontakt'), '/');

    Route::get($path, [ContactController::class, 'show'])->name('contact.show');
    Route::post($path, [ContactController::class, 'store'])
        ->middleware('throttle:'.(int) config('moonshine-contact.spam.per_minute', 5).',1')
        ->name('contact.store');
});
