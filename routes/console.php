<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('tutorials:check-videos')->dailyAt('02:00')->withoutOverlapping();
