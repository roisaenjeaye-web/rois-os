<?php
namespace App\Services\Security;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class SsoHandoffService
{
    public static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    public static function base64UrlDecode(string $data): string|false
    {
        $pad = strlen($data) % 4;
        if ($pad > 0) $data .= str_repeat('=', 4 - $pad);
        return base64_decode(strtr($data, '-_', '+/'), true);
    }

    /** @return array{token: string, jti: string, expires_at: int} */
    public function issue(string $targetApp, string $ownerEmail): array
    {
        $secret = trim((string) config('services.sso.shared_secret', ''));
        if ($secret === '') throw new RuntimeException('SSO_SHARED_SECRET is not configured.');
        $jti = (string) Str::uuid7();
        $iat = time();
        $exp = $iat + 30;
        $payload = [
            'iss' => 'rois-os',
            'aud' => $targetApp,
            'sub' => mb_strtolower(trim($ownerEmail)),
            'role' => 'owner',
            'jti' => $jti,
            'iat' => $iat,
            'exp' => $exp,
        ];
        $payloadB64 = self::base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $sigB64 = self::base64UrlEncode(hash_hmac('sha256', "v1.{$payloadB64}", $secret, true));
        $token = "v1.{$payloadB64}.{$sigB64}";

        DB::table('sys_sso_nonces')->insert([
            'jti' => $jti,
            'target_app' => $targetApp,
            'user_email' => $payload['sub'],
            'expires_at' => date('Y-m-d H:i:s', $exp),
            'consumed_at' => null,
        ]);

        return ['token' => $token, 'jti' => $jti, 'expires_at' => $exp];
    }

    /** @return array<string, mixed> */
    public function verifyToken(string $token, string $expectedAud, string $secret): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3 || $parts[0] !== 'v1' || trim($secret) === '') {
            throw new RuntimeException('Invalid SSO token format');
        }
        [$ver, $payloadB64, $sigB64] = $parts;
        $expectedSig = self::base64UrlEncode(hash_hmac('sha256', "{$ver}.{$payloadB64}", $secret, true));
        if (! hash_equals($expectedSig, $sigB64)) {
            throw new RuntimeException('Invalid SSO signature');
        }
        $raw = self::base64UrlDecode($payloadB64);
        $data = $raw !== false ? json_decode($raw, true) : null;
        if (! is_array($data)) throw new RuntimeException('Invalid SSO payload');
        $now = time();
        if (($data['iss'] ?? '') !== 'rois-os') throw new RuntimeException('Invalid SSO issuer');
        if (($data['aud'] ?? '') !== $expectedAud) throw new RuntimeException('Invalid SSO audience');
        if (($data['role'] ?? '') !== 'owner') throw new RuntimeException('Invalid SSO role');
        if (empty($data['jti']) || ! isset($data['iat'], $data['exp'])) throw new RuntimeException('Missing SSO claims');
        if ($now > ((int) $data['exp'] + 5)) throw new RuntimeException('SSO token expired');
        if (((int) $data['iat']) > ($now + 5)) throw new RuntimeException('SSO token not yet valid');
        return $data;
    }
}
