<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\Contracts;

/**
 * Common contract for subscription setup payloads.
 *
 * Implemented by the Standard Checkout and Custom Checkout request DTOs.
 */
interface SubscriptionSetupRequestInterface
{
    public function getMerchantOrderId(): string;

    public function getMerchantSubscriptionId(): string;

    /**
     * Checkout flow this payload is built for: 'standard' or 'custom'.
     */
    public function getCheckoutMode(): string;

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
