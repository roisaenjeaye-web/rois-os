<?php
namespace Tests\Feature;

use App\Services\Security\OwnerSecurityService;
use App\Services\Security\TotpService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Phase3SecurityAndSsoTest extends TestCase
{
    public function test_sudo_mode_blocks_destructive_actions_and_unlocks_after_confirm(): void
    {
        $ownerPass = (string) config('services.rois.owner_password');
        $session = ['rois_owner_authenticated' => true, 'rois_owner_username' => 'rois', 'rois_owner_2fa_verified' => true];

        $this->withSession($session)
            ->postJson('/command/api/ban', ['ip' => '198.51.100.1', 'jail' => 'sshd'])
            ->assertStatus(423)
            ->assertJson(['code' => 'SUDO_REQUIRED']);

        $this->withSession($session)
            ->postJson('/security/ics/rotate')
            ->assertStatus(423);

        $this->withSession($session)
            ->postJson('/security/sudo-confirm', ['password' => $ownerPass])
            ->assertOk()
            ->assertJson(['ok' => true, 'expires_in' => 900]);
    }

    public function test_totp_2fa_enforcement_and_recovery_cleanup(): void
    {
        $sec = app(OwnerSecurityService::class);
        $totp = app(TotpService::class);
        $user = $sec->ensureOwnerUser();
        $origSecret = $user->two_factor_secret;
        $origCodes = $user->two_factor_recovery_codes;
        $origConfirmed = $user->two_factor_confirmed_at;

        try {
            $rawSecret = $totp->generateSecret();
            $validCode = $totp->getCode($rawSecret);
            $this->assertTrue($totp->verifyCode($rawSecret, $validCode));
            $this->assertFalse($totp->verifyCode($rawSecret, '000000' === $validCode ? '111111' : '000000'));

            $user->two_factor_secret = Crypt::encryptString($rawSecret);
            $user->two_factor_recovery_codes = json_encode([]);
            $user->two_factor_confirmed_at = now();
            $user->save();

            // Authenticated without 2FA must be blocked
            $this->withSession(['rois_owner_authenticated' => true, 'rois_owner_username' => 'rois', 'rois_owner_2fa_verified' => false])
                ->getJson('/command/api/overview')
                ->assertStatus(403)
                ->assertJson(['code' => 'TWO_FACTOR_REQUIRED']);

            $this->withSession(['rois_owner_authenticated' => true, 'rois_owner_username' => 'rois', 'rois_owner_2fa_verified' => false])
                ->post('/sso/launch/rok-db')
                ->assertRedirect('/2fa');

            // Verify 2FA unlocks session
            $this->withSession(['rois_owner_authenticated' => true, 'rois_owner_username' => 'rois', 'rois_owner_2fa_verified' => false])
                ->postJson('/2fa', ['code' => $validCode])
                ->assertOk()
                ->assertJson(['ok' => true]);
        } finally {
            $user->two_factor_secret = $origSecret;
            $user->two_factor_recovery_codes = $origCodes;
            $user->two_factor_confirmed_at = $origConfirmed;
            $user->save();
            DB::table('sys_auth_audits')->where('event_type', '2fa_failed')->delete();
        }
    }

    public function test_ics_feed_requires_valid_64_hex_token_and_rotates(): void
    {
        $sec = app(OwnerSecurityService::class);
        $oldTok = $sec->getOrCreateIcsToken();
        $this->assertEquals(64, strlen($oldTok));

        $this->get('/api/calendar.ics')->assertStatus(403);
        $this->get('/api/calendar.ics?token=invalid')->assertStatus(403);
        $this->get('/api/calendar.ics?token='.$oldTok)->assertOk();

        $newTok = $sec->rotateIcsToken();
        $this->assertNotEquals($oldTok, $newTok);
        $this->get('/api/calendar.ics?token='.$oldTok)->assertStatus(403);
        $this->get('/api/calendar.ics?token='.$newTok)->assertOk();
    }

    public function test_sso_launch_issues_v1_token_and_records_nonce(): void
    {
        $res = $this->withSession(['rois_owner_authenticated' => true, 'rois_owner_username' => 'rois', 'rois_owner_2fa_verified' => true])
            ->post('/sso/launch/rok-db');

        $res->assertStatus(302);
        $this->assertStringContainsString('no-referrer', (string) $res->headers->get('Referrer-Policy'));
        $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
        $loc = (string) $res->headers->get('Location');
        $this->assertStringContainsString('/auth/sso?token=v1.', $loc);

        parse_str((string) parse_url($loc, PHP_URL_QUERY), $q);
        $parts = explode('.', $q['token'] ?? '');
        $payload = json_decode(base64_decode(strtr($parts[1], '-_', '+/')), true);
        $jti = $payload['jti'] ?? '';
        $this->assertTrue(DB::table('sys_sso_nonces')->where('jti', $jti)->exists());

        // Cleanup synthetic nonce + audit
        DB::table('sys_sso_nonces')->where('jti', $jti)->delete();
        DB::table('sys_auth_audits')->where('event_type', 'sso_handoff')->where('meta_json', 'like', "%{$jti}%")->delete();
    }

    public function test_session_revoke_deletes_target_session_row(): void
    {
        $fakeId = 'p3-test-session-'.bin2hex(random_bytes(8));
        DB::table('sessions')->insert([
            'id' => $fakeId, 'user_id' => null, 'ip_address' => '198.51.100.77',
            'user_agent' => 'phpunit-test', 'payload' => base64_encode('a:0:{}'), 'last_activity' => time(),
        ]);
        try {
            $this->withSession(['rois_owner_authenticated' => true, 'rois_owner_username' => 'rois', 'rois_owner_2fa_verified' => true, 'rois_sudo_confirmed_at' => time()])
                ->deleteJson("/security/sessions/revoke/{$fakeId}")
                ->assertOk()
                ->assertJson(['ok' => true, 'revoked' => 1]);
            $this->assertFalse(DB::table('sessions')->where('id', $fakeId)->exists());
        } finally {
            DB::table('sessions')->where('id', $fakeId)->delete();
            DB::table('sys_admin_actions')->where('action_type', 'session_revoke')->where('target', 'like', 'p3-test-session-%')->delete();
        }
    }
}
