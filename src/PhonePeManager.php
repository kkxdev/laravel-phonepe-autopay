<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe;

use Kkxdev\PhonePe\Api\V1\AuthApi;
use Kkxdev\PhonePe\Api\V1\RedemptionApi;
use Kkxdev\PhonePe\Api\V1\RefundApi;
use Kkxdev\PhonePe\Api\V1\SubscriptionApi;
use Kkxdev\PhonePe\Contracts\AuthApiInterface;
use Kkxdev\PhonePe\Contracts\RedemptionApiInterface;
use Kkxdev\PhonePe\Contracts\RefundApiInterface;
use Kkxdev\PhonePe\Contracts\SubscriptionApiInterface;
use Kkxdev\PhonePe\Contracts\WebhookVerifierInterface;
use Kkxdev\PhonePe\DTO\Webhook\WebhookEvent;
use Kkxdev\PhonePe\Support\EnvironmentResolver;
use InvalidArgumentException;

/**
 * PhonePe Manager
 *
 * Main entry point for PhonePe SDK. Provides access to all API resources.
 */
final class PhonePeManager
{
    public function __construct(
        private CheckoutFlow $standardFlow,
        private CheckoutFlow $customFlow,
        private WebhookVerifierInterface $webhookVerifier,
        private EnvironmentResolver $environmentResolver,
        private string $version = 'v1'
    ) {}

    /**
     * Standard Checkout flow (PhonePe-hosted checkout, /checkout/v2 endpoints)
     */
    public function standard(): CheckoutFlow
    {
        return $this->standardFlow;
    }

    /**
     * Custom Checkout flow (merchant-built UPI intent, /subscriptions/v2 endpoints)
     */
    public function custom(): CheckoutFlow
    {
        return $this->customFlow;
    }

    /**
     * Get Authentication API
     *
     * @deprecated Use standard()->auth() or custom()->auth(). Auth is identical in both flows.
     *
     * @return AuthApiInterface
     */
    public function auth(): AuthApiInterface
    {
        return $this->standardFlow->auth();
    }

    /**
     * Get Subscription API
     *
     * @deprecated Use standard()->subscription() or custom()->subscription(). Aliases the standard flow.
     *
     * @return SubscriptionApiInterface
     */
    public function subscription(): SubscriptionApiInterface
    {
        return $this->standardFlow->subscription();
    }

    /**
     * Get Redemption API
     *
     * @deprecated Use standard()->redemption() or custom()->redemption(). Aliases the standard flow.
     *
     * @return RedemptionApiInterface
     */
    public function redemption(): RedemptionApiInterface
    {
        return $this->standardFlow->redemption();
    }

    /**
     * Get Refund API
     *
     * @deprecated Use standard()->refund() or custom()->refund(). Aliases the standard flow.
     *
     * @return RefundApiInterface
     */
    public function refund(): RefundApiInterface
    {
        return $this->standardFlow->refund();
    }

    /**
     * Get Webhook Verifier
     *
     * @return WebhookVerifierInterface
     */
    public function webhook(): WebhookVerifierInterface
    {
        return $this->webhookVerifier;
    }

    /**
     * Get API version
     *
     * @return string
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * Verify and parse webhook payload
     *
     * @param string $authHeader
     * @param array<string, mixed> $payload
     * @return WebhookEvent
     */
    public function verifyWebhook(string $authHeader, array $payload): WebhookEvent
    {
        return $this->webhookVerifier->verify($authHeader, $payload);
    }

    /**
     * Get success redirect URL for current environment
     *
     * @return string
     */
    public function getSuccessUrl(): string
    {
        return $this->environmentResolver->getSuccessUrl();
    }

    /**
     * Get failure redirect URL for current environment
     *
     * @return string
     */
    public function getFailureUrl(): string
    {
        return $this->environmentResolver->getFailureUrl();
    }
}
