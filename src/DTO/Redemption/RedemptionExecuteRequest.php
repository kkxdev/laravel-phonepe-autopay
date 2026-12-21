<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\DTO\Redemption;

use Kkxdev\PhonePe\Exceptions\ValidationException;

/**
 * Redemption Execute Request DTO
 *
 * PhonePe's Execute Redemption API accepts a single body field, `merchantOrderId`,
 * which must be the same value used in the Notify request. Reusing it is what
 * ties the debit to the notification; PhonePe documents no idempotency key.
 */
final class RedemptionExecuteRequest
{
    /**
     * @param string $merchantOrderId Same merchantOrderId used in the Notify request
     * @param string|null $idempotencyKey Deprecated and ignored: PhonePe does not document an idempotency key
     *                                    for this API, so it is no longer sent (body or header).
     */
    public function __construct(
        public string $merchantOrderId,
        public ?string $idempotencyKey = null
    ) {
        if ($idempotencyKey !== null) {
            trigger_error(
                'RedemptionExecuteRequest: $idempotencyKey is deprecated and ignored; PhonePe does not support it. '
                . 'Use the merchantOrderId from the Notify request.',
                E_USER_DEPRECATED
            );
        }

        $this->validate();
    }

    public static function fromArray(array $data): self
    {
        return new self(
            merchantOrderId: $data['merchantOrderId'] ?? ''
        );
    }

    public function toArray(): array
    {
        return [
            'merchantOrderId' => $this->merchantOrderId,
        ];
    }

    private function validate(): void
    {
        if (empty($this->merchantOrderId)) {
            throw ValidationException::missingField('merchantOrderId');
        }

        if (strlen($this->merchantOrderId) > 63) {
            throw ValidationException::invalidField(
                'merchantOrderId',
                'Must not exceed 63 characters'
            );
        }
    }
}
