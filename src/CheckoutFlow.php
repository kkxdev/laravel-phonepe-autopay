<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe;

use Kkxdev\PhonePe\Contracts\AuthApiInterface;
use Kkxdev\PhonePe\Contracts\RedemptionApiInterface;
use Kkxdev\PhonePe\Contracts\RefundApiInterface;
use Kkxdev\PhonePe\Contracts\SubscriptionApiInterface;

/**
 * Checkout Flow
 *
 * A bundle of API resources bound to one checkout flow (standard or custom).
 * Obtain via PhonePe::standard() or PhonePe::custom().
 */
final class CheckoutFlow
{
    public function __construct(
        private string $mode,
        private AuthApiInterface $authApi,
        private SubscriptionApiInterface $subscriptionApi,
        private RedemptionApiInterface $redemptionApi,
        private RefundApiInterface $refundApi
    ) {}

    /**
     * 'standard' or 'custom'
     */
    public function mode(): string
    {
        return $this->mode;
    }

    public function auth(): AuthApiInterface
    {
        return $this->authApi;
    }

    public function subscription(): SubscriptionApiInterface
    {
        return $this->subscriptionApi;
    }

    public function redemption(): RedemptionApiInterface
    {
        return $this->redemptionApi;
    }

    public function refund(): RefundApiInterface
    {
        return $this->refundApi;
    }
}
