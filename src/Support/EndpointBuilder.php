<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\Support;

/**
 * Endpoint Builder
 *
 * Constructs PhonePe API endpoint URLs.
 */
final class EndpointBuilder
{
    public function __construct(
        private EnvironmentResolver $environment,
        private string $mode = CheckoutMode::STANDARD
    ) {
        CheckoutMode::assertValid($mode);
    }

    /**
     * Get a copy of this builder targeting another checkout flow
     */
    public function withMode(string $mode): self
    {
        return new self($this->environment, $mode);
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    private function isCustom(): bool
    {
        return $this->mode === CheckoutMode::CUSTOM;
    }

    /**
     * Prefix for flow-specific endpoints.
     *
     * Standard: /{pg}/checkout/v2/subscriptions
     * Custom:   /{pg}/subscriptions/v2
     */
    private function subscriptionsBase(): string
    {
        return $this->isCustom()
            ? sprintf('/%s/subscriptions/v2', $this->environment->getPgPrefix())
            : sprintf('/%s/checkout/v2/subscriptions', $this->environment->getPgPrefix());
    }

    /**
     * Build OAuth token endpoint
     *
     * @return string
     */
    public function authToken(): string
    {
        return sprintf(
            '/%s/v1/oauth/token',
            $this->environment->getOAuthPrefix()
        );
    }

    /**
     * Build subscription setup endpoint
     *
     * @return string
     */
    public function subscriptionSetup(): string
    {
        return $this->isCustom()
            ? sprintf('/%s/subscriptions/v2/setup', $this->environment->getPgPrefix())
            : sprintf('/%s/checkout/v2/pay', $this->environment->getPgPrefix());
    }

    /**
     * Build order status endpoint
     *
     * @param string $merchantOrderId
     * @param bool $includeDetails
     * @return string
     */
    public function orderStatus(string $merchantOrderId, bool $includeDetails = true): string
    {
        return $this->orderStatusPath($merchantOrderId, $includeDetails);
    }

    /**
     * Order status path (shared by setup, notification and redemption order status).
     *
     * Standard: /checkout/v2/order/{id}/status
     * Custom:   /subscriptions/v2/order/{id}/status
     */
    private function orderStatusPath(string $merchantOrderId, bool $includeDetails): string
    {
        $endpoint = sprintf(
            $this->isCustom() ? '/%s/subscriptions/v2/order/%s/status' : '/%s/checkout/v2/order/%s/status',
            $this->environment->getPgPrefix(),
            rawurlencode($merchantOrderId)
        );

        return $includeDetails ? "{$endpoint}?details=true" : $endpoint;
    }

    /**
     * Build notification status endpoint (same resource as order status)
     */
    public function notificationStatus(string $merchantOrderId): string
    {
        return $this->orderStatusPath($merchantOrderId, false);
    }

    /**
     * Build subscription status endpoint
     *
     * @param string $merchantSubscriptionId
     * @return string
     */
    public function subscriptionStatus(string $merchantSubscriptionId): string
    {
        $endpoint = sprintf('%s/%s/status', $this->subscriptionsBase(), rawurlencode($merchantSubscriptionId));

        // `details=true` is only documented for the custom flow
        return $this->isCustom() ? "{$endpoint}?details=true" : $endpoint;
    }

    /**
     * Build subscription cancel endpoint
     *
     * @param string $merchantSubscriptionId
     * @return string
     */
    public function subscriptionCancel(string $merchantSubscriptionId): string
    {
        return sprintf('%s/%s/cancel', $this->subscriptionsBase(), rawurlencode($merchantSubscriptionId));
    }

    /**
     * Build redemption notify endpoint
     *
     * @return string
     */
    public function redemptionNotify(): string
    {
        return $this->subscriptionsBase() . '/notify';
    }

    /**
     * Build redemption execute endpoint
     *
     * @return string
     */
    public function redemptionExecute(): string
    {
        return $this->subscriptionsBase() . '/redeem';
    }

    /**
     * Build redemption order status endpoint
     *
     * @param string $merchantOrderId
     * @param bool $includeDetails
     * @return string
     */
    public function redemptionOrderStatus(string $merchantOrderId, bool $includeDetails = true): string
    {
        return $this->orderStatusPath($merchantOrderId, $includeDetails);
    }

    /**
     * Build refund endpoint
     *
     * @return string
     */
    public function refund(): string
    {
        return sprintf(
            '/%s/payments/v2/refund',
            $this->environment->getPgPrefix()
        );
    }

    /**
     * Build refund status endpoint
     *
     * @param string $merchantRefundId
     * @return string
     */
    public function refundStatus(string $merchantRefundId): string
    {
        return sprintf(
            '/%s/payments/v2/refund/%s/status',
            $this->environment->getPgPrefix(),
            $merchantRefundId
        );
    }

    /**
     * Build full URL
     *
     * @param string $endpoint
     * @return string
     */
    public function buildUrl(string $endpoint): string
    {
        return $this->environment->getBaseUrl() . $endpoint;
    }
}
