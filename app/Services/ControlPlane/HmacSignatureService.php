<?php
namespace App\Services\ControlPlane;
use Illuminate\Http\Request;

class HmacSignatureService
{
    public function sign(string $rawBody, string $secret, ?int $timestamp = null): array
    {
        $ts = $timestamp ?? time();
        return [
            'X-Rois-Timestamp' => (string) $ts,
            'X-Rois-Signature' => 'sha256='.hash_hmac('sha256', "{$ts}.{$rawBody}", $secret),
        ];
    }

    public function verify(Request $request, string $secret, int $maxSkewSec = 60): bool
    {
        $secret = trim($secret);
        $tsRaw = trim((string) $request->header('X-Rois-Timestamp', ''));
        $sigHeader = trim((string) $request->header('X-Rois-Signature', ''));
        if ($secret === '' || $tsRaw === '' || ! ctype_digit($tsRaw) || $sigHeader === '') {
            return false;
        }
        if (abs(time() - (int) $tsRaw) > $maxSkewSec) {
            return false;
        }
        $expected = 'sha256='.hash_hmac('sha256', "{$tsRaw}.".$request->getContent(), $secret);
        return hash_equals($expected, $sigHeader);
    }
}
