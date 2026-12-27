<?php
namespace App\Services\Security;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class TotpService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(int $bytes = 20): string
    {
        return $this->base32Encode(random_bytes($bytes));
    }

    public function provisioningUri(string $secret, string $account, string $issuer = 'ROIS-OS'): string
    {
        $label = rawurlencode("{$issuer}:{$account}");
        return "otpauth://totp/{$label}?secret={$secret}&issuer=".rawurlencode($issuer).'&algorithm=SHA1&digits=6&period=30';
    }

    public function getCode(string $base32Secret, ?int $timestamp = null): string
    {
        $key = $this->base32Decode($base32Secret);
        $counter = intdiv($timestamp ?? time(), 30);
        $binCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $code = ((ord($hash[$offset]) & 0x7F) << 24)
            | ((ord($hash[$offset + 1]) & 0xFF) << 16)
            | ((ord($hash[$offset + 2]) & 0xFF) << 8)
            | (ord($hash[$offset + 3]) & 0xFF);
        return str_pad((string) ($code % 1000000), 6, '0', STR_PAD_LEFT);
    }

    public function verifyCode(string $base32Secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $clean = preg_replace('/\D+/', '', $code) ?? '';
        if (strlen($clean) !== 6) return false;
        $now = $timestamp ?? time();
        for ($i = -$window; $i <= $window; $i++) {
            if (hash_equals($this->getCode($base32Secret, $now + ($i * 30)), $clean)) {
                return true;
            }
        }
        return false;
    }

    /** @return array{plain: array<int, string>, hashed: array<int, string>} */
    public function generateRecoveryCodes(int $count = 8): array
    {
        $plain = []; $hashed = [];
        for ($i = 0; $i < $count; $i++) {
            $c = strtoupper(Str::random(4).'-'.Str::random(4));
            $plain[] = $c;
            $hashed[] = Hash::make($c);
        }
        return ['plain' => $plain, 'hashed' => $hashed];
    }

    /** @param array<int, string> $hashedCodes */
    public function consumeRecoveryCode(string $input, array &$hashedCodes): bool
    {
        $clean = strtoupper(trim($input));
        foreach ($hashedCodes as $idx => $hash) {
            if (Hash::check($clean, $hash)) {
                unset($hashedCodes[$idx]);
                $hashedCodes = array_values($hashedCodes);
                return true;
            }
        }
        return false;
    }

    private function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $ch) {
            $bits .= str_pad(decbin(ord($ch)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::ALPHABET[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
        }
        return $out;
    }

    private function base32Decode(string $b32): string
    {
        $b32 = strtoupper(preg_replace('/[^A-Z2-7]/', '', $b32) ?? '');
        $bits = '';
        for ($i = 0, $len = strlen($b32); $i < $len; $i++) {
            $pos = strpos(self::ALPHABET, $b32[$i]);
            if ($pos !== false) $bits .= str_pad(decbin($pos), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) $out .= chr(bindec($byte));
        }
        return $out;
    }
}
