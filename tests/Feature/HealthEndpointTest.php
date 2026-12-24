<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthEndpointTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'services.rois.owner_username' => 'rois',
            'services.rois.owner_password' => 'secret-pass-123',
            'services.rois.cron_secret' => 'super-secret-cron-token',
            'services.telegram.bot_token' => 'test-bot-token',
            'services.telegram.owner_chat_id' => '999888777',
            'services.deepseek.api_key' => 'sk-test-deepseek',
        ]);
    }

    public function test_health_endpoint_reports_runtime_state_without_leaking_secrets(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('database.connection', 'sqlite')
            ->assertJsonPath('database.connected', true)
            ->assertJsonPath('database.ephemeral', false)
            ->assertJsonPath('database.persistent', true)
            ->assertJsonPath('migrations.pending', 0)
            ->assertJsonPath('checks.app_key', true)
            ->assertJsonPath('checks.owner_login', true)
            ->assertJsonPath('checks.cron_secret', true)
            ->assertJsonPath('checks.telegram_bot', true)
            ->assertJsonPath('checks.telegram_owner_chat', true)
            ->assertJsonPath('checks.ai_provider', true)
            ->assertJsonPath('warnings', []);

        $response->assertJsonStructure([
            'ok',
            'service',
            'app' => ['env', 'debug', 'timezone', 'url', 'laravel', 'php', 'vercel'],
            'database' => ['connection', 'ephemeral', 'persistent', 'sqlite_path', 'sqlite_exists', 'connected', 'error'],
            'migrations' => ['ran', 'available', 'pending'],
            'checks',
            'warnings',
        ]);

        $content = (string) $response->getContent();
        $this->assertStringNotContainsString('test-bot-token', $content);
        $this->assertStringNotContainsString('secret-pass-123', $content);
        $this->assertStringNotContainsString('super-secret-cron-token', $content);
        $this->assertStringNotContainsString('sk-test-deepseek', $content);
    }

    public function test_health_endpoint_flags_ephemeral_database_and_missing_configuration(): void
    {
        // Path /tmp menandai database sementara Vercel; koneksi in-memory dibiarkan
        // terbuka agar state RefreshDatabase milik test lain tidak terganggu.
        config([
            'database.connections.sqlite.database' => '/tmp/rois-os-health-'.uniqid().'.sqlite',
            'services.rois.owner_password' => '',
            'services.rois.cron_secret' => '',
            'services.telegram.bot_token' => '',
            'services.telegram.owner_chat_id' => '',
            'services.deepseek.api_key' => '',
            'services.openrouter.api_key' => '',
        ]);

        $response = $this->getJson('/api/health');

        $response->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('database.ephemeral', true)
            ->assertJsonPath('database.persistent', false)
            ->assertJsonPath('database.sqlite_exists', false)
            ->assertJsonPath('checks.app_key', true)
            ->assertJsonPath('checks.owner_login', false)
            ->assertJsonPath('checks.cron_secret', false)
            ->assertJsonPath('checks.telegram_bot', false)
            ->assertJsonPath('checks.telegram_owner_chat', false)
            ->assertJsonPath('checks.ai_provider', false);

        $warnings = $response->json('warnings');
        $this->assertIsArray($warnings);

        $this->assertTrue(collect($warnings)->contains(
            fn (string $warning) => str_contains($warning, 'Database sementara di /tmp')
        ));
        $this->assertTrue(collect($warnings)->contains(
            fn (string $warning) => str_contains($warning, 'CRON_SECRET')
        ));
        $this->assertTrue(collect($warnings)->contains(
            fn (string $warning) => str_contains($warning, 'TELEGRAM_BOT_TOKEN')
        ));
        $this->assertTrue(collect($warnings)->contains(
            fn (string $warning) => str_contains($warning, 'AI Coach')
        ));
        $this->assertTrue(collect($warnings)->contains(
            fn (string $warning) => str_contains($warning, 'OWNER_USERNAME')
        ));
    }
}
