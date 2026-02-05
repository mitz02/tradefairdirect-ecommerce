<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Schedule;

Schedule::command('jobs:auto-delete-expired')->daily();
Schedule::command('flash-sales:process')->everyMinute();
Schedule::command('history:clean-old')->daily();
Schedule::command('sponsored-products:deactivate-expired')->daily();

