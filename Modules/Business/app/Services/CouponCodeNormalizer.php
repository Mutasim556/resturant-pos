<?php

declare(strict_types=1);

namespace Modules\Business\Services;

use InvalidArgumentException;

/**
 * R056: Central coupon code normalisation policy.
 * - Trims leading/trailing whitespace
 * - Converts ASCII letters to uppercase
 * - Preserves A-Z, 0-9, '-' and '_'
 * - Rejects internal whitespace, invisible/unsupported characters, and length > 32
 */
class CouponCodeNormalizer
{
    public const MAX_LENGTH = 32;

    public function normalize(string $rawCode): string
    {
        $trimmed = trim($rawCode);
        if ($trimmed === '') {
            throw new InvalidArgumentException('Coupon code cannot be empty.');
        }

        if (strlen($trimmed) > self::MAX_LENGTH) {
            throw new InvalidArgumentException('Coupon code exceeds maximum length of ' . self::MAX_LENGTH . ' characters.');
        }

        $upper = strtoupper($trimmed);
        if (!preg_match('/^[A-Z0-9_-]+$/', $upper)) {
            throw new InvalidArgumentException('Coupon code contains invalid characters or internal whitespace.');
        }

        return $upper;
    }

    public function generateSecureCode(string $prefix = 'PROMO', int $randomBytes = 4): string
    {
        $cleanPrefix = $this->normalize($prefix);
        $suffix = strtoupper(bin2hex(random_bytes($randomBytes)));

        return substr("{$cleanPrefix}-{$suffix}", 0, self::MAX_LENGTH);
    }
}
