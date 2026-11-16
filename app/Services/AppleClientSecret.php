<?php

namespace App\Services;

use RuntimeException;

/**
 * Sign in with Apple needs a client_secret that is a JWT signed with your .p8 key (ES256),
 * valid up to 6 months. We generate it on the fly so it never expires in .env.
 */
class AppleClientSecret
{
    public static function make(string $teamId, string $clientId, string $keyId, string $privateKey, int $ttl = 3600): string
    {
        $header = ['alg' => 'ES256', 'kid' => $keyId, 'typ' => 'JWT'];
        $now = time();
        $claims = ['iss' => $teamId, 'iat' => $now, 'exp' => $now + $ttl, 'aud' => 'https://appleid.apple.com', 'sub' => $clientId];

        $input = self::b64(json_encode($header)).'.'.self::b64(json_encode($claims));
        $key = openssl_pkey_get_private(str_replace('\n', "\n", $privateKey));
        if (! $key || ! openssl_sign($input, $der, $key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('Apple private key (APPLE_PRIVATE_KEY) is invalid.');
        }

        return $input.'.'.self::b64(self::derToJose($der));
    }

    /** OpenSSL returns an ASN.1 DER signature; JWT ES256 needs raw R||S (64 bytes). */
    private static function derToJose(string $der): string
    {
        $offset = 2 + (ord($der[1]) & 0x80 ? ord($der[1]) & 0x7f : 0);
        $parts = [];
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$offset + 1]);
            $int = substr($der, $offset + 2, $len);
            $parts[] = str_pad(ltrim($int, "\x00"), 32, "\x00", STR_PAD_LEFT);
            $offset += 2 + $len;
        }

        return $parts[0].$parts[1];
    }

    private static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }
}
