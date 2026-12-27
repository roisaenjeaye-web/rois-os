<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneTelemetryCommand extends Command
{
    protected $signature = 'rois:prune-telemetry';
    protected $description = 'Prune Control Plane telemetry tables in TiDB-safe chunks';

    public function handle(): int
    {
        $rules = [
            ['sys_metric_snapshots', 'recorded_at', now()->subDays(30)],
            ['sys_security_events', 'detected_at', now()->subDays(90)],
            ['sys_auth_audits', 'created_at', now()->subDays(90)],
            ['sys_service_checks', 'checked_at', now()->subDays(14)],
            ['sys_ai_router_logs', 'recorded_at', now()->subDays(30)],
            ['sys_cron_runs', 'ran_at', now()->subDays(30)],
            ['sys_sso_nonces', 'expires_at', now()->subDay()],
        ];

        $totalDeleted = 0;
        foreach ($rules as [$table, $col, $cutoff]) {
            $deleted = 0;
            $cutoffStr = $cutoff->toDateTimeString();
            do {
                $affected = DB::affectingStatement(
                    "DELETE FROM `{$table}` WHERE `{$col}` < ? LIMIT 5000",
                    [$cutoffStr]
                );
                $deleted += $affected;
                if ($affected > 0) {
                    usleep(100000);
                }
            } while ($affected >= 5000);

            $totalDeleted += $deleted;
            $this->line("{$table}: deleted={$deleted} (before {$cutoffStr})");
        }

        $this->info("Total pruned: {$totalDeleted}");
        return self::SUCCESS;
    }
}
