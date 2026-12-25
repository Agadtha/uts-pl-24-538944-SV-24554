<?php

namespace App\Http\Controllers;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class HealthController extends Controller
{
    // GET /health : 200 jika database dan cache sehat, 503 jika ada yang bermasalah
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->check('database', function () {
                DB::select('select 1');
            }),
            'cache' => $this->check('cache', function () {
                $key = 'health:' . bin2hex(random_bytes(4));
                Cache::put($key, 'ok', 10);
                $nilai = Cache::get($key);
                Cache::forget($key);

                if ($nilai !== 'ok') {
                    throw new \RuntimeException('nilai cache tidak terbaca');
                }
            }),
        ];

        $sehat = collect($checks)->every(fn ($c) => $c['status'] === 'ok');

        return response()->json([
            'status' => $sehat ? 'healthy' : 'unhealthy',
            'checks' => $checks,
        ], $sehat ? 200 : 503);
    }

    private function check(string $komponen, Closure $fn): array
    {
        try {
            $fn();

            return ['status' => 'ok'];
        } catch (\Throwable $e) {
            // Hanya jenis error yang dicatat, bukan pesan mentah (bisa memuat detail koneksi)
            Log::error('health.gagal', [
                'aksi'     => "memeriksa $komponen",
                'komponen' => $komponen,
                'alasan'   => class_basename($e),
            ]);

            return ['status' => 'down', 'error' => class_basename($e)];
        }
    }
}
