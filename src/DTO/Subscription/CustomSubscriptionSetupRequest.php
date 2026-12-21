<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\DTO\Subscription;

use Kkxdev\PhonePe\Contracts\SubscriptionSetupRequestInterface;
use Kkxdev\PhonePe\Exceptions\ValidationException;

/**
 * Subscription Setup Request DTO (Custom Checkout, UPI Intent)
 *
 * POST /subscriptions/v2/setup
 *
 * Response contains an `intentUrl` (upi://mandate...) to open in the UPI app.
 */
final class CustomSubscriptionSetupRequest implements SubscriptionSetupRequestInterface
{
    public const FREQUENCIES = [
        'DAILY', 'WEEKLY', 'FORTNIGHTLY', 'MONTHLY', 'BIMONTHLY',
        'QUARTERLY', 'HALFYEARLY', 'YEARLY', 'ON_DEMAND',
    ];

    public const IOS_TARGET_APPS = ['PHONEPE', 'GPAY', 'PAYTM', 'CRED', 'SUPERMONEY', 'BHIM', 'AMAZON'];

    /**
     * @param string $targetApp Android: UPI app package name (e.g. com.phonepe.app); iOS: one of IOS_TARGET_APPS
     * @param string $deviceOS 'Android' or 'iOS' (case-insensitive)
     * @param int|null $expireAt Order expiry, epoch ms (max 15 min for intent)
     * @param int|null $subscriptionExpireAt Subscription expiry, epoch ms (default 30 years)
     */
    public function __construct(
        public string $merchantOrderId,
        public int $amount,
        public string $merchantSubscriptionId,
        public string $authWorkflowType,
        public string $amountType,
        public int $maxAmount,
        public string $frequency,
        public string $targetApp,
        public string $deviceOS,
        public ?int $expireAt = null,
        public ?int $subscriptionExpireAt = null,
        public ?array $metaInfo = null
    ) {
        $this->validate();
    }

    public static function fromArray(array $data): self
    {
        return new self(
            merchantOrderId: $data['merchantOrderId'] ?? '',
            amount: (int) ($data['amount'] ?? 0),
            merchantSubscriptionId: $data['merchantSubscriptionId'] ?? '',
            authWorkflowType: $data['authWorkflowType'] ?? '',
            amountType: $data['amountType'] ?? '',
            maxAmount: (int) ($data['maxAmount'] ?? 0),
            frequency: $data['frequency'] ?? '',
            targetApp: $data['targetApp'] ?? '',
            deviceOS: $data['deviceOS'] ?? '',
            expireAt: isset($data['expireAt']) ? (int) $data['expireAt'] : null,
            subscriptionExpireAt: isset($data['subscriptionExpireAt']) ? (int) $data['subscriptionExpireAt'] : null,
            metaInfo: $data['metaInfo'] ?? null
        );
    }

    public function getMerchantOrderId(): string
    {
        return $this->merchantOrderId;
    }

    public function getMerchantSubscriptionId(): string
    {
        return $this->merchantSubscriptionId;
    }

    public function getCheckoutMode(): string
    {
        return 'custom';
    }

    public function toArray(): array
    {
        $paymentFlow = [
            'type' => 'SUBSCRIPTION_SETUP',
            'merchantSubscriptionId' => $this->merchantSubscriptionId,
            'authWorkflowType' => $this->authWorkflowType,
            'amountType' => $this->amountType,
            'maxAmount' => $this->maxAmount,
            'frequency' => $this->frequency,
            'paymentMode' => [
                'type' => 'UPI_INTENT',
                'targetApp' => $this->targetApp,
            ],
        ];

        if ($this->subscriptionExpireAt !== null) {
            $paymentFlow['expireAt'] = $this->subscriptionExpireAt;
        }

        $payload = [
            'merchantOrderId' => $this->merchantOrderId,
            'amount' => $this->amount,
            'paymentFlow' => $paymentFlow,
            'deviceContext' => [
                'deviceOS' => $this->normalizedDeviceOS(),
            ],
        ];

        if ($this->expireAt !== null) {
            $payload['expireAt'] = $this->expireAt;
        }

        if ($this->metaInfo !== null) {
            $payload['metaInfo'] = $this->metaInfo;
        }

        return $payload;
    }

    private function normalizedDeviceOS(): string
    {
        return strtolower($this->deviceOS) === 'ios' ? 'iOS' : 'Android';
    }

    private function validate(): void
    {
        $errors = [];

        if (empty($this->merchantOrderId)) {
            $errors['merchantOrderId'] = ['Merchant order ID is required'];
        } elseif (strlen($this->merchantOrderId) > 63) {
            $errors['merchantOrderId'] = ['Merchant order ID must not exceed 63 characters'];
        } elseif (!preg_match('/^[A-Za-z0-9_-]+$/', $this->merchantOrderId)) {
            $errors['merchantOrderId'] = ['Only alphanumerics, underscore and hyphen are allowed'];
        }

        if (empty($this->merchantSubscriptionId)) {
            $errors['merchantSubscriptionId'] = ['Merchant subscription ID is required'];
        }

        if (!in_array($this->authWorkflowType, ['TRANSACTION', 'PENNY_DROP'], true)) {
            $errors['authWorkflowType'] = ['Must be TRANSACTION or PENNY_DROP'];
        } elseif ($this->authWorkflowType === 'PENNY_DROP' && $this->amount !== 200) {
            $errors['amount'] = ['Amount must be exactly 200 paise for PENNY_DROP'];
        } elseif ($this->authWorkflowType === 'TRANSACTION' && $this->amount < 100) {
            $errors['amount'] = ['Amount must be at least 100 paise for TRANSACTION'];
        }

        if (!in_array($this->amountType, ['FIXED', 'VARIABLE'], true)) {
            $errors['amountType'] = ['Must be FIXED or VARIABLE'];
        }

        if ($this->maxAmount <= 0) {
            $errors['maxAmount'] = ['Max amount must be greater than 0'];
        }

        if (!in_array($this->frequency, self::FREQUENCIES, true)) {
            $errors['frequency'] = ['Frequency must be one of: ' . implode(', ', self::FREQUENCIES)];
        }

        if (!in_array(strtolower($this->deviceOS), ['android', 'ios'], true)) {
            $errors['deviceOS'] = ['Must be Android or iOS'];
        } elseif (empty($this->targetApp)) {
            $errors['targetApp'] = ['Target app is required'];
        } elseif (strtolower($this->deviceOS) === 'ios' && !in_array($this->targetApp, self::IOS_TARGET_APPS, true)) {
            $errors['targetApp'] = ['For iOS must be one of: ' . implode(', ', self::IOS_TARGET_APPS)];
        }

        if (!empty($errors)) {
            throw ValidationException::fromErrors($errors);
        }
    }
}
