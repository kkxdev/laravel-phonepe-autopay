<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\DTO\Redemption;

use Kkxdev\PhonePe\Exceptions\ValidationException;

/**
 * Redemption Notify Request DTO
 */
final class RedemptionNotifyRequest
{
    public function __construct(
        public string $merchantOrderId,
        public int $amount,
        public string $merchantSubscriptionId,
        public string $redemptionRetryStrategy = 'STANDARD',
        public ?bool $autoDebit = null,
        public ?array $metaInfo = null,
    ) {
        $this->validate();
    }

    public static function fromArray(array $data): self
    {
        return new self(
            merchantOrderId: $data['merchantOrderId'] ?? '',
            amount: (int) ($data['amount'] ?? 0),
            merchantSubscriptionId: $data['merchantSubscriptionId'] ?? '',
            redemptionRetryStrategy: $data['redemptionRetryStrategy'] ?? 'STANDARD',
            autoDebit: $data['autoDebit'] ?? false,
            metaInfo: $data['metaInfo'] ?? null,
        );
    }

    /**
     * @param string $mode 'standard' (SUBSCRIPTION_CHECKOUT_REDEMPTION) or 'custom' (SUBSCRIPTION_REDEMPTION)
     */
    public function toArray(string $mode = 'standard'): array
    {
        $custom = $mode === 'custom';

        $payload = [
            'merchantOrderId' => $this->merchantOrderId,
            'amount' => $this->amount,
            'paymentFlow' => [
                'type' => $custom ? 'SUBSCRIPTION_REDEMPTION' : 'SUBSCRIPTION_CHECKOUT_REDEMPTION',
                'merchantSubscriptionId' => $this->merchantSubscriptionId,
                'redemptionRetryStrategy' => $this->redemptionRetryStrategy,
                'autoDebit' => $this->autoDebit ?? false,
            ],
        ];

        // metaInfo is only documented for the custom flow
        if ($custom && $this->metaInfo !== null) {
            $payload['metaInfo'] = $this->metaInfo;
        }

        return $payload;
    }

    private function validate(): void
    {
        $errors = [];

        if (empty($this->merchantOrderId)) {
            $errors['merchantOrderId'] = ['Merchant order ID is required'];
        } elseif (strlen($this->merchantOrderId) > 63) {
            $errors['merchantOrderId'] = ['Merchant order ID must not exceed 63 characters'];
        }

        if ($this->amount <= 0) {
            $errors['amount'] = ['Amount must be greater than 0'];
        }

        if (empty($this->merchantSubscriptionId)) {
            $errors['merchantSubscriptionId'] = ['Merchant subscription ID is required'];
        }

        if (!in_array($this->redemptionRetryStrategy, ['STANDARD', 'CUSTOM'], true)) {
            $errors['redemptionRetryStrategy'] = ['Retry strategy must be STANDARD or CUSTOM'];
        }

        if (!empty($errors)) {
            throw ValidationException::fromErrors($errors);
        }
    }
}
