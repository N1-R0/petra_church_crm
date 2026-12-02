<?php

use App\Http\Middleware\FeatureMiddleware;
use App\Http\Middleware\GivingFeatureMiddleware;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\PermissionMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Console\Scheduling\Schedule;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withEvents(discover: [__DIR__.'/../app/Listeners'])
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('queue:work database --queue=mail-essential,mail-operational,default --stop-when-empty --tries=3 --timeout=60 --max-time=45')
            ->everyMinute()
            ->withoutOverlapping(2);

        $schedule->command('petra:outreach-reminders')
            ->hourly()
            ->withoutOverlapping(10)
            ->onOneServer();
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [HandleInertiaRequests::class]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'feature' => FeatureMiddleware::class,
            'giving' => GivingFeatureMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {})
    ->create();
