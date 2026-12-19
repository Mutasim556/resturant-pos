<?php

namespace Modules\Business\Services;

use InvalidArgumentException;

class MoneyPence
{
    public const MAX_SAFE_PENCE = 100_000_000; // £1,000,000.00
    public const MAX_QUANTITY = 10_000;

    public static function parseGbpToPence(string|int|float $input): int
    {
        if (is_int($input)) {
            if ($input < 0 || $input > self::MAX_SAFE_PENCE) {
                throw new InvalidArgumentException('Monetary value out of bounds.');
            }
            return $input * 100;
        }

        $raw = trim((string) $input);
        $raw = ltrim($raw, "£ \t\n\r\0\x0B");

        if ($raw === '' || ! preg_match('/^\d+(?:\.\d{1,2})?$/', $raw)) {
            throw new InvalidArgumentException("Invalid GBP monetary format: '{$input}'.");
        }

        [$pounds, $pence] = array_pad(explode('.', $raw, 2), 2, '0');
        $pence = str_pad($pence, 2, '0', STR_PAD_RIGHT);

        $total = ((int) $pounds * 100) + (int) $pence;
        if ($total < 0 || $total > self::MAX_SAFE_PENCE) {
            throw new InvalidArgumentException('Monetary value exceeds maximum supported bounds.');
        }

        return $total;
    }

    public static function assertSafePence(int $pence): int
    {
        if ($pence < 0 || $pence > self::MAX_SAFE_PENCE) {
            throw new InvalidArgumentException('Integer-pence value out of bounds.');
        }

        return $pence;
    }

    public static function formatGbp(int $pence): string
    {
        return '£' . number_format($pence / 100, 2, '.', '');
    }
}
