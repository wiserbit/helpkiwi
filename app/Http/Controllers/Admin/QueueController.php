<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class QueueController extends Controller
{
    public function index(): Response
    {
        $pendingJobs = [];
        $pendingCount = 0;

        if (Schema::hasTable('jobs')) {
            $pendingCount = DB::table('jobs')->count();
            $rows = DB::table('jobs')
                ->orderByDesc('id')
                ->limit(25)
                ->get();

            foreach ($rows as $row) {
                $payload = json_decode((string) $row->payload, true);
                $pendingJobs[] = [
                    'id' => $row->id,
                    'queue' => $row->queue,
                    'display_name' => (string) ($payload['displayName'] ?? 'Unknown Job'),
                    'attempts' => (int) $row->attempts,
                    'created_at' => $row->created_at ? Carbon::createFromTimestamp((int) $row->created_at)->toIso8601String() : null,
                ];
            }
        }

        $failedJobs = [];
        $failedCount = 0;

        if (Schema::hasTable('failed_jobs')) {
            $failedCount = DB::table('failed_jobs')->count();
            $rows = DB::table('failed_jobs')
                ->orderByDesc('id')
                ->limit(50)
                ->get();

            foreach ($rows as $row) {
                $payload = json_decode((string) $row->payload, true);
                $firstLine = strtok((string) $row->exception, "\n") ?: '';
                $failedJobs[] = [
                    'id' => $row->id,
                    'uuid' => $row->uuid,
                    'connection' => $row->connection,
                    'queue' => $row->queue,
                    'display_name' => (string) ($payload['displayName'] ?? 'Unknown Job'),
                    'exception_summary' => mb_substr(trim($firstLine), 0, 240, 'UTF-8'),
                    'failed_at' => (string) $row->failed_at,
                ];
            }
        }

        return Inertia::render('Admin/Queues/Index', [
            'summary' => [
                'connection' => (string) config('queue.default', 'database'),
                'pending_count' => $pendingCount,
                'failed_count' => $failedCount,
            ],
            'pendingJobs' => $pendingJobs,
            'failedJobs' => $failedJobs,
        ]);
    }

    public function retry(string $id): RedirectResponse
    {
        $job = DB::table('failed_jobs')
            ->where('id', $id)
            ->orWhere('uuid', $id)
            ->first();

        if ($job === null) {
            return back()->withErrors(['queue' => 'Failed job not found.']);
        }

        Artisan::call('queue:retry', ['id' => [$job->uuid]]);

        return back()->with('status', "Retried failed job #{$job->id}.");
    }

    public function retryAll(): RedirectResponse
    {
        Artisan::call('queue:retry', ['id' => ['all']]);

        return back()->with('status', 'All failed jobs pushed back onto the queue.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $deleted = DB::table('failed_jobs')
            ->where('id', $id)
            ->orWhere('uuid', $id)
            ->delete();

        if ($deleted === 0) {
            return back()->withErrors(['queue' => 'Failed job not found.']);
        }

        return back()->with('status', "Deleted failed job #{$id}.");
    }

    public function flush(): RedirectResponse
    {
        Artisan::call('queue:flush');

        return back()->with('status', 'All failed jobs flushed.');
    }
}
