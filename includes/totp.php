<?php
/**
 * ONE VISION COMMUNITY — DOUBLE AUTHENTIFICATION TOTP (RFC 6238, PHP PUR)
 * Compatible Google Authenticator, Authy, 1Password, Microsoft Authenticator.
 */

class TotpAuth {
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret(int $length = 16): string {
        $bytes = random_bytes($length);
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[ord($bytes[$i]) & 31];
        }
        return $secret;
    }

    public static function base32Decode(string $secret): string {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret));
        $bits = '';
        $len = strlen($secret);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos(self::BASE32_ALPHABET, $secret[$i]);
            if ($val === false) {
                continue;
            }
            $bits .= str_pad(decbin($val), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        for ($i = 0; $i + 8 <= strlen($bits); $i += 8) {
            $out .= chr(bindec(substr($bits, $i, 8)));
        }
        return $out;
    }

    public static function getCode(string $secret, ?int $timestamp = null, int $period = 30, int $digits = 6): string {
        $ts = $timestamp ?? time();
        $counter = intdiv($ts, $period);
        $binaryCounter = pack('N*', 0) . pack('N*', $counter);
        $key = self::base32Decode($secret);
        $hash = hash_hmac('sha1', $binaryCounter, $key, true);
        $offset = ord($hash[19]) & 0x0F;
        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );
        $mod = 10 ** $digits;
        return str_pad((string)($truncated % $mod), $digits, '0', STR_PAD_LEFT);
    }

    public static function verifyCode(string $secret, string $code, int $discrepancy = 1, int $period = 30): bool {
        $clean = preg_replace('/\D/', '', trim($code));
        if (strlen($clean) !== 6 || empty($secret)) {
            return false;
        }
        $now = time();
        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $expected = self::getCode($secret, $now + ($i * $period), $period, 6);
            if (hash_equals($expected, $clean)) {
                return true;
            }
        }
        return false;
    }

    public static function getProvisioningUri(string $email, string $secret, string $issuer = 'One Vision Community'): string {
        $label = rawurlencode($issuer . ':' . $email);
        return 'otpauth://totp/' . $label . '?secret=' . rawurlencode($secret) . '&issuer=' . rawurlencode($issuer) . '&digits=6&period=30';
    }
}
