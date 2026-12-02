<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

class SchedulerController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $configuredSecret = (string) config('notifications.cron_secret');
        $providedSecret = (string) $request->bearerToken();

        abort_if(
            $configuredSecret === '' || ! hash_equals($configuredSecret, $providedSecret),
            403,
            'Invalid scheduler credentials.',
        );

        $lock = Cache::lock('petra:scheduler-run', 55);

        if (! $lock->get()) {
            return response()->json(['status' => 'already-running'], 202);
        }

        try {
            $exitCode = Artisan::call('schedule:run', ['--no-interaction' => true]);

            return response()->json([
                'status' => $exitCode === 0 ? 'ok' : 'failed',
                'exit_code' => $exitCode,
            ], $exitCode === 0 ? 200 : 500);
        } finally {
            $lock->release();
        }
    }
}