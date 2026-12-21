<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe;

use Closure;
use InvalidArgumentException;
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
        private RefundApiInterface $refundApi,
        private ?Closure $merchantScope = null
    ) {}

    /**
     * 'standard' or 'custom'
     */
    public function mode(): string
    {
        return $this->mode;
    }

    /**
     * Get a copy of this flow that sends the given end merchant's ID as
     * X-MERCHANT-ID, overriding `phonepe.partner.merchant_id`.
     *
     * The original flow is unchanged, and the OAuth token is shared.
     *
     * @throws InvalidArgumentException When the merchant ID is empty
     */
    public function forMerchant(string $merchantId): self
    {
        $merchantId = trim($merchantId);

        if ($merchantId === '') {
            throw new InvalidArgumentException('Merchant ID must not be empty.');
        }

        if ($this->merchantScope === null) {
            throw new \LogicException('This flow was constructed without merchant scoping support.');
        }

        return ($this->merchantScope)($merchantId);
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
