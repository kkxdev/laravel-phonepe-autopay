<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\Support;

use InvalidArgumentException;

/**
 * Checkout flow identifiers.
 *
 * - standard: PhonePe-hosted checkout (redirect), endpoints under /checkout/v2
 * - custom:   merchant-built UPI intent flow, endpoints under /subscriptions/v2
 */
final class CheckoutMode
{
    public const STANDARD = 'standard';
    public const CUSTOM = 'custom';

    public static function assertValid(string $mode): void
    {
        if (!in_array($mode, [self::STANDARD, self::CUSTOM], true)) {
            throw new InvalidArgumentException(
                sprintf("Unknown checkout mode '%s'. Use 'standard' or 'custom'.", $mode)
            );
        }
    }

    private function __construct() {}
}
