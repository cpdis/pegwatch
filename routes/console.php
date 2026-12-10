<?php

use App\Http\Controllers\TileController;
use Illuminate\Support\Facades\Schedule;

// Needs the scheduler running (on Laravel Cloud: enable it for the app).
Schedule::command('pegwatch:release-reminders')->everyFifteenMinutes()->withoutOverlapping();
// Unconfirmed watches a day after their link expired, and accounts nobody confirmed.
Schedule::command('model:prune')->daily();
// Expired tiles: their keys change every ingest run and the database cache store
// never deletes a row nobody reads again. Kept out of the ingest hook, whose
// request must finish inside the gateway timeout.
Schedule::call(fn () => TileController::pruneExpired())->name('prune-tile-cache')->hourly()->withoutOverlapping();
// Whatever of the weekly digest the ingest hook had no time to send.
Schedule::command('pegwatch:send-digest --unfinished')->everyFifteenMinutes()->withoutOverlapping();
