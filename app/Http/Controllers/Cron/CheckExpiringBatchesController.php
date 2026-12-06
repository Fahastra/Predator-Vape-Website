<?php

namespace App\Http\Controllers\Cron;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;

class CheckExpiringBatchesController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $expected = (string) config('services.cron.secret', '');
        $provided = (string) $request->bearerToken();

        if ($expected === '' || ! hash_equals($expected, $provided)) {
            abort(403, 'Unauthorized cron invocation.');
        }

        $exitCode = Artisan::call('inventory:check-expiring-batches');

        return response()->json([
            'status' => $exitCode === 0 ? 'ok' : 'error',
            'exit_code' => $exitCode,
            'output' => trim(Artisan::output()),
        ], $exitCode === 0 ? 200 : 500);
    }
}
