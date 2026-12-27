<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('sys_nodes')) {
            Schema::create('sys_nodes', function (Blueprint $table) {
                $table->id();
                $table->string('name', 64)->unique();
                $table->string('hostname', 128)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('os_info', 128)->nullable();
                $table->enum('status', ['online', 'degraded', 'offline'])->default('online');
                $table->timestamp('last_seen_at')->nullable();
                $table->json('meta_json')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sys_metric_snapshots')) {
            Schema::create('sys_metric_snapshots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('node_id')->constrained('sys_nodes')->cascadeOnDelete();
                $table->decimal('cpu_pct', 5, 2)->default(0);
                $table->unsignedInteger('ram_used_mb')->default(0);
                $table->unsignedInteger('ram_total_mb')->default(0);
                $table->decimal('disk_used_gb', 7, 2)->default(0);
                $table->decimal('disk_total_gb', 7, 2)->default(0);
                $table->decimal('load_1m', 5, 2)->default(0);
                $table->unsignedBigInteger('net_rx_kb')->default(0);
                $table->unsignedBigInteger('net_tx_kb')->default(0);
                $table->unsignedTinyInteger('docker_running')->default(0);
                $table->unsignedTinyInteger('docker_total')->default(0);
                $table->timestamp('recorded_at')->useCurrent();
                $table->index(['node_id', 'recorded_at']);
            });
        }

        if (! Schema::hasTable('sys_security_events')) {
            Schema::create('sys_security_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('node_id')->constrained('sys_nodes')->cascadeOnDelete();
                $table->enum('source', ['ssh_fail2ban', 'nginx_scanner', 'ufw_drop', 'resource_anomaly']);
                $table->enum('severity', ['low', 'medium', 'high', 'critical'])->default('medium');
                $table->string('attacker_ip', 45);
                $table->string('target_path', 255)->nullable();
                $table->unsignedInteger('hit_count')->default(1);
                $table->string('action_taken', 100)->default('logged');
                $table->boolean('is_banned')->default(false);
                $table->text('raw_excerpt')->nullable();
                $table->timestamp('detected_at')->useCurrent();
                $table->index(['severity', 'detected_at']);
                $table->index(['attacker_ip', 'detected_at']);
                $table->index(['is_banned', 'detected_at']);
            });
        }

        if (! Schema::hasTable('sys_auth_audits')) {
            Schema::create('sys_auth_audits', function (Blueprint $table) {
                $table->id();
                $table->enum('app_name', ['rois-os', 'rok-db', 'email-aja']);
                $table->string('user_email', 191);
                $table->string('user_role', 32)->nullable();
                $table->enum('event_type', ['login_success', 'login_failed', 'sso_handoff', 'lockout', 'logout', '2fa_failed']);
                $table->string('ip_address', 45)->default('');
                $table->string('user_agent', 255)->default('');
                $table->json('meta_json')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['app_name', 'created_at']);
                $table->index(['event_type', 'created_at']);
                $table->index(['ip_address', 'created_at']);
            });
        }

        if (! Schema::hasTable('sys_service_checks')) {
            Schema::create('sys_service_checks', function (Blueprint $table) {
                $table->id();
                $table->string('service_name', 64);
                $table->string('target_url', 255);
                $table->enum('status', ['up', 'degraded', 'down'])->default('up');
                $table->unsignedSmallInteger('http_code')->nullable();
                $table->unsignedInteger('latency_ms')->nullable();
                $table->string('error_message', 255)->nullable();
                $table->timestamp('checked_at')->useCurrent();
                $table->index(['service_name', 'checked_at']);
            });
        }

        if (! Schema::hasTable('sys_ai_router_logs')) {
            Schema::create('sys_ai_router_logs', function (Blueprint $table) {
                $table->id();
                $table->string('provider', 64);
                $table->unsignedSmallInteger('active_keys')->default(0);
                $table->unsignedSmallInteger('cooldown_keys')->default(0);
                $table->unsignedSmallInteger('failed_keys')->default(0);
                $table->json('details_json')->nullable();
                $table->timestamp('recorded_at')->useCurrent();
                $table->index(['provider', 'recorded_at']);
            });
        }

        if (! Schema::hasTable('sys_cron_runs')) {
            Schema::create('sys_cron_runs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('node_id')->constrained('sys_nodes')->cascadeOnDelete();
                $table->string('job_name', 100);
                $table->enum('status', ['success', 'failed', 'timeout'])->default('success');
                $table->unsignedInteger('duration_ms')->default(0);
                $table->text('output_excerpt')->nullable();
                $table->timestamp('ran_at')->useCurrent();
                $table->index(['job_name', 'ran_at']);
            });
        }

        if (! Schema::hasTable('sys_incidents')) {
            Schema::create('sys_incidents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('node_id')->nullable()->constrained('sys_nodes')->nullOnDelete();
                $table->string('source', 64);
                $table->enum('severity', ['warning', 'critical'])->default('warning');
                $table->string('title', 191);
                $table->text('details')->nullable();
                $table->enum('status', ['open', 'acked', 'resolved'])->default('open');
                $table->timestamp('acked_at')->nullable();
                $table->timestamp('resolved_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'severity', 'created_at']);
            });
        }

        if (! Schema::hasTable('sys_approvals')) {
            Schema::create('sys_approvals', function (Blueprint $table) {
                $table->id();
                $table->string('app_name', 32);
                $table->string('action_type', 64);
                $table->string('summary', 255);
                $table->json('payload_json')->nullable();
                $table->enum('status', ['pending', 'approved', 'rejected'])->default('pending');
                $table->string('decided_by_email', 191)->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('sys_backup_logs')) {
            Schema::create('sys_backup_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('node_id')->constrained('sys_nodes')->cascadeOnDelete();
                $table->string('target_name', 64);
                $table->decimal('size_mb', 8, 2)->default(0);
                $table->char('checksum_sha256', 64)->default('');
                $table->enum('integrity_status', ['verified', 'corrupted', 'missing'])->default('verified');
                $table->timestamp('backed_up_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('sys_sso_nonces')) {
            Schema::create('sys_sso_nonces', function (Blueprint $table) {
                $table->id();
                $table->char('jti', 36)->unique();
                $table->string('target_app', 32);
                $table->string('user_email', 191);
                $table->timestamp('expires_at');
                $table->timestamp('consumed_at')->nullable();
            });
        }

        if (! Schema::hasTable('sys_admin_actions')) {
            Schema::create('sys_admin_actions', function (Blueprint $table) {
                $table->id();
                $table->string('actor_email', 191);
                $table->string('action_type', 64);
                $table->string('target', 191);
                $table->json('payload_json')->nullable();
                $table->enum('result_status', ['success', 'failed'])->default('success');
                $table->string('ip_address', 45)->default('');
                $table->timestamp('created_at')->useCurrent();
                $table->index(['action_type', 'created_at']);
            });
        }
    }

    public function down(): void
    {
        // Non-destructive safety: drop only if explicitly rolled back during dev
        foreach ([
            'sys_admin_actions',
            'sys_sso_nonces',
            'sys_backup_logs',
            'sys_approvals',
            'sys_incidents',
            'sys_cron_runs',
            'sys_ai_router_logs',
            'sys_service_checks',
            'sys_auth_audits',
            'sys_security_events',
            'sys_metric_snapshots',
            'sys_nodes',
        ] as $tbl) {
            Schema::dropIfExists($tbl);
        }
    }
};
