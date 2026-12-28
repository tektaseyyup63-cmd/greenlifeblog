<?php

namespace App\Services;

class TwoFactorService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function secret(): string
    {
        return $this->encode(random_bytes(20));
    }

    public function verify(string $secret, string $code, ?int $time = null): bool
    {
        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $counter = (int) floor(($time ?? time()) / 30);
        for ($offset = -1; $offset <= 1; $offset++) {
            $binary = pack('N2', 0, $counter + $offset);
            $digest = hash_hmac('sha1', $binary, $this->decode($secret), true);
            $position = ord($digest[19]) & 0x0F;
            $number = (unpack('N', substr($digest, $position, 4))[1] & 0x7FFFFFFF) % 1_000_000;
            if (hash_equals(str_pad((string) $number, 6, '0', STR_PAD_LEFT), $code)) {
                return true;
            }
        }

        return false;
    }

    private function encode(string $bytes): string
    {
        $bits = '';
        foreach (str_split($bytes) as $byte) {
            $bits .= str_pad(decbin(ord($byte)), 8, '0', STR_PAD_LEFT);
        }
        $output = '';
        foreach (str_split($bits, 5) as $chunk) {
            if (strlen($chunk) === 5) {
                $output .= self::ALPHABET[bindec($chunk)];
            }
        }

        return $output;
    }

    private function decode(string $encoded): string
    {
        $bits = '';
        foreach (str_split(strtoupper($encoded)) as $character) {
            $index = strpos(self::ALPHABET, $character);
            if ($index !== false) {
                $bits .= str_pad(decbin($index), 5, '0', STR_PAD_LEFT);
            }
        }
        $binary = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $binary .= chr(bindec($byte));
            }
        }

        return $binary;
    }
}
