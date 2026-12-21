<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\DTO\Redemption;

/**
 * Redemption Status Response DTO
 *
 * Maps the order status response for redemption orders (same resource as
 * notification status and setup order status, per flow).
 */
final class RedemptionStatusResponse
{
    public function __construct(
        public string $merchantOrderId,
        public string $orderId,
        public string $state,
        public int $amount,
        public ?string $transactionId = null,
        public ?array $transactionDetails = null,
        public ?string $errorCode = null,
        /** One entry per payment attempt (transactionId, state, amount, instrument, rail, ...) */
        public ?array $paymentDetails = null,
        /** type, merchantSubscriptionId, redemptionRetryStrategy, autoDebit, validAfter, validUpto, notifiedAt */
        public ?array $paymentFlow = null,
        public ?string $currency = null,
        public ?array $metaInfo = null,
        /** Epoch milliseconds */
        public ?int $expireAt = null,
        public ?string $detailedErrorCode = null,
        public ?string $merchantId = null
    ) {}

    public static function fromResponse(array $data): self
    {
        return new self(
            merchantOrderId: $data['merchantOrderId'] ?? '',
            orderId: $data['orderId'] ?? '',
            state: $data['state'] ?? '',
            amount: (int) ($data['amount'] ?? 0),
            transactionId: $data['transactionId'] ?? self::latestTransactionId($data['paymentDetails'] ?? null),
            transactionDetails: $data['transactionDetails'] ?? null,
            errorCode: $data['errorCode'] ?? null,
            paymentDetails: $data['paymentDetails'] ?? null,
            paymentFlow: $data['paymentFlow'] ?? null,
            currency: $data['currency'] ?? null,
            metaInfo: $data['metaInfo'] ?? null,
            expireAt: isset($data['expireAt']) ? (int) $data['expireAt'] : null,
            detailedErrorCode: $data['detailedErrorCode'] ?? null,
            merchantId: $data['merchantId'] ?? null
        );
    }

    public function toArray(): array
    {
        return array_filter([
            'merchantOrderId' => $this->merchantOrderId,
            'orderId' => $this->orderId,
            'state' => $this->state,
            'amount' => $this->amount,
            'transactionId' => $this->transactionId,
            'transactionDetails' => $this->transactionDetails,
            'errorCode' => $this->errorCode,
            'paymentDetails' => $this->paymentDetails,
            'paymentFlow' => $this->paymentFlow,
            'currency' => $this->currency,
            'metaInfo' => $this->metaInfo,
            'expireAt' => $this->expireAt,
            'detailedErrorCode' => $this->detailedErrorCode,
            'merchantId' => $this->merchantId,
        ], fn($v) => $v !== null);
    }

    /**
     * transactionId of the most recent payment attempt, if any.
     *
     * The API returns transactionId inside paymentDetails[], not at the top level.
     */
    private static function latestTransactionId(?array $paymentDetails): ?string
    {
        if (empty($paymentDetails)) {
            return null;
        }

        $latest = null;
        foreach ($paymentDetails as $attempt) {
            if (!is_array($attempt) || !isset($attempt['transactionId'])) {
                continue;
            }
            if ($latest === null || ($attempt['timestamp'] ?? 0) >= ($latest['timestamp'] ?? 0)) {
                $latest = $attempt;
            }
        }

        return $latest['transactionId'] ?? null;
    }

    public function isCompleted(): bool
    {
        return $this->state === 'COMPLETED';
    }

    public function isFailed(): bool
    {
        return $this->state === 'FAILED';
    }

    public function isPending(): bool
    {
        return $this->state === 'PENDING';
    }

    public function isNotified(): bool
    {
        return $this->state === 'NOTIFIED';
    }
}
