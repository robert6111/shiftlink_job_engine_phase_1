<?php

use App\Models\MatchingScoreHistory;
use App\Models\VerificationCode;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled maintenance
|--------------------------------------------------------------------------
| These need "php artisan schedule:run" every minute from cron (see the
| Deployment section of AGENTS.md). Without it nothing below ever runs and
| the tables named here grow without bound.
*/

// Matching score history and spent one-time codes, per the windows in
// config/shiftlink.php. Audit logs, earnings, employer cost records and
// attendance are never pruned: removing them is a business decision.
Schedule::command('model:prune', [
    '--model' => [
        MatchingScoreHistory::class,
        VerificationCode::class,
    ],
])->daily()->onOneServer();

// Expired password reset tokens.
Schedule::command('auth:clear-resets')->daily()->onOneServer();
