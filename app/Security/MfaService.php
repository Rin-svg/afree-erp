<?php

declare(strict_types=1);

namespace App\Security;

use Afree\Base\Identity\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class MfaService
{
    private const string BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function generateSecret(): string
    {
        return $this->encodeBase32(random_bytes(20));
    }

    public function codeAt(string $secret, int $timestamp): string
    {
        $key = $this->decodeBase32($secret);
        $counter = intdiv($timestamp, 30);
        $message = pack('N2', intdiv($counter, 0x100000000), $counter % 0x100000000);
        $digest = hash_hmac('sha1', $message, $key, true);
        $offset = ord($digest[19]) & 0x0F;
        $binary = ((ord($digest[$offset]) & 0x7F) << 24)
            | ((ord($digest[$offset + 1]) & 0xFF) << 16)
            | ((ord($digest[$offset + 2]) & 0xFF) << 8)
            | (ord($digest[$offset + 3]) & 0xFF);

        return str_pad((string) ($binary % 1_000_000), 6, '0', STR_PAD_LEFT);
    }

    public function verifyTotp(string $secret, string $code, ?int $timestamp = null): bool
    {
        return $this->counterForCode($secret, $code, $timestamp) !== null;
    }

    public function consumeTotp(User $user, string $secret, string $code, ?int $timestamp = null): bool
    {
        $counter = $this->counterForCode($secret, $code, $timestamp);
        if ($counter === null) {
            return false;
        }

        return DB::transaction(function () use ($user, $counter): bool {
            $row = DB::table('base_users')
                ->where('id', $user->getKey())
                ->lockForUpdate()
                ->first(['mfa_last_counter']);
            if ($row === null || ($row->mfa_last_counter !== null && $counter <= (int) $row->mfa_last_counter)) {
                return false;
            }

            return DB::table('base_users')
                ->where('id', $user->getKey())
                ->update(['mfa_last_counter' => $counter]) === 1;
        });
    }

    private function counterForCode(string $secret, string $code, ?int $timestamp = null): ?int
    {
        if (preg_match('/^\d{6}$/', $code) !== 1) {
            return null;
        }

        $timestamp ??= time();
        foreach ([-1, 0, 1] as $window) {
            $counter = intdiv($timestamp + ($window * 30), 30);
            if (hash_equals($this->codeAt($secret, $timestamp + ($window * 30)), $code)) {
                return $counter;
            }
        }

        return null;
    }

    public function provisioningUri(string $email, string $secret, string $issuer): string
    {
        $label = rawurlencode($issuer.':'.$email);
        $query = http_build_query([
            'secret' => $secret,
            'issuer' => $issuer,
            'algorithm' => 'SHA1',
            'digits' => 6,
            'period' => 30,
        ], '', '&', PHP_QUERY_RFC3986);

        return "otpauth://totp/{$label}?{$query}";
    }

    /**
     * @return list<string>
     */
    public function replaceRecoveryCodes(User $user): array
    {
        $codes = [];
        $rows = [];
        for ($index = 0; $index < 10; $index++) {
            $raw = strtoupper(bin2hex(random_bytes(10)));
            $code = implode('-', str_split($raw, 5));
            $codes[] = $code;
            $rows[] = [
                'id' => (string) Str::uuid(),
                'user_id' => $user->getKey(),
                'code_hash' => Hash::make($raw),
                'created_at' => now(),
                'used_at' => null,
            ];
        }

        DB::table('base_user_recovery_codes')->where('user_id', $user->getKey())->delete();
        DB::table('base_user_recovery_codes')->insert($rows);

        return $codes;
    }

    public function consumeRecoveryCode(User $user, string $code): bool
    {
        $normalized = strtoupper(str_replace(['-', ' '], '', trim($code)));
        if (preg_match('/^[A-F0-9]{20}$/', $normalized) !== 1) {
            return false;
        }

        foreach (DB::table('base_user_recovery_codes')
            ->where('user_id', $user->getKey())
            ->whereNull('used_at')
            ->get(['id', 'code_hash']) as $row) {
            if (! Hash::check($normalized, $row->code_hash)) {
                continue;
            }

            return DB::table('base_user_recovery_codes')
                ->where('id', $row->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]) === 1;
        }

        return false;
    }

    private function encodeBase32(string $bytes): string
    {
        $encoded = '';
        $buffer = 0;
        $bits = 0;

        foreach (unpack('C*', $bytes) as $byte) {
            $buffer = ($buffer << 8) | $byte;
            $bits += 8;
            while ($bits >= 5) {
                $bits -= 5;
                $encoded .= self::BASE32_ALPHABET[($buffer >> $bits) & 0x1F];
                $buffer &= (1 << $bits) - 1;
            }
        }

        if ($bits > 0) {
            $encoded .= self::BASE32_ALPHABET[($buffer << (5 - $bits)) & 0x1F];
        }

        return $encoded;
    }

    private function decodeBase32(string $encoded): string
    {
        $encoded = strtoupper(rtrim(str_replace([' ', '-'], '', $encoded), '='));
        if ($encoded === '' || preg_match('/^[A-Z2-7]+$/', $encoded) !== 1) {
            throw new InvalidArgumentException('Invalid Base32 MFA secret.');
        }

        $buffer = 0;
        $bits = 0;
        $decoded = '';
        foreach (str_split($encoded) as $character) {
            $value = strpos(self::BASE32_ALPHABET, $character);
            if ($value === false) {
                throw new InvalidArgumentException('Invalid Base32 MFA secret.');
            }
            $buffer = ($buffer << 5) | $value;
            $bits += 5;
            if ($bits >= 8) {
                $bits -= 8;
                $decoded .= chr(($buffer >> $bits) & 0xFF);
                $buffer &= (1 << $bits) - 1;
            }
        }

        return $decoded;
    }
}
