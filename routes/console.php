<?php

use App\Support\Audit;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => Audit::jalankanEtl())
    ->name('etl-penuh')
    ->dailyAt('01:00')
    ->timezone('Asia/Jakarta')
    ->withoutOverlapping();