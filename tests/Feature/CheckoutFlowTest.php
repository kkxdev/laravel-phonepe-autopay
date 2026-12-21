<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\Tests\Feature;

use Kkxdev\PhonePe\CheckoutFlow;
use Kkxdev\PhonePe\Contracts\HttpClientInterface;
use Kkxdev\PhonePe\DTO\Redemption\RedemptionNotifyRequest;
use Kkxdev\PhonePe\DTO\Subscription\CustomSubscriptionSetupRequest;
use Kkxdev\PhonePe\DTO\Subscription\SubscriptionSetupRequest;
use Kkxdev\PhonePe\Exceptions\ValidationException;
use Kkxdev\PhonePe\Facades\PhonePe;
use Kkxdev\PhonePe\Tests\TestCase;
use Mockery;

class CheckoutFlowTest extends TestCase
{
    /** @var array<int, array{string, string, array}> */
    private array $calls = [];

    /** @var array<int, array> */
    private array $headers = [];

    protected function setUp(): void
    {
        parent::setUp();

        $mock = Mockery::mock(HttpClientInterface::class);
        $mock->shouldReceive('send')->andReturnUsing(function (string $method, string $url, array $headers = [], ?array $body = null, ?string $type = null) {
            if (str_contains($url, 'oauth/token')) {
                return ['access_token' => 't', 'token_type' => 'O-Bearer', 'expires_at' => time() + 3600];
            }
            $this->calls[] = [$method, $url, $body ?? []];
            $this->headers[] = $headers;

            return [
                'orderId' => 'OMO1', 'state' => 'PENDING', 'merchantOrderId' => 'ORD_1',
                'merchantSubscriptionId' => 'SUB_1', 'subscriptionId' => 'OMS1',
            ];
        });
        $this->app->instance(HttpClientInterface::class, $mock);
    }

    private function lastUrl(): string
    {
        return $this->calls[count($this->calls) - 1][1];
    }

    private function lastBody(): array
    {
        return $this->calls[count($this->calls) - 1][2];
    }

    private function customSetup(array $override = []): CustomSubscriptionSetupRequest
    {
        return CustomSubscriptionSetupRequest::fromArray($override + [
            'merchantOrderId' => 'ORD_1', 'amount' => 100, 'merchantSubscriptionId' => 'SUB_1',
            'authWorkflowType' => 'TRANSACTION', 'amountType' => 'FIXED', 'maxAmount' => 100,
            'frequency' => 'ON_DEMAND', 'targetApp' => 'com.phonepe.app', 'deviceOS' => 'android',
        ]);
    }

    public function test_flows_are_exposed(): void
    {
        $this->assertInstanceOf(CheckoutFlow::class, PhonePe::standard());
        $this->assertSame('standard', PhonePe::standard()->mode());
        $this->assertSame('custom', PhonePe::custom()->mode());
        $this->assertNotSame(PhonePe::standard()->subscription(), PhonePe::custom()->subscription());
        // Deprecated alias == standard
        $this->assertSame(PhonePe::standard()->subscription(), PhonePe::subscription());
    }

    public function test_custom_setup_hits_subscriptions_endpoint_with_intent_payload(): void
    {
        PhonePe::custom()->subscription()->setup($this->customSetup());

        $this->assertStringEndsWith('/pg-sandbox/subscriptions/v2/setup', $this->lastUrl());
        $body = $this->lastBody();
        $this->assertSame('SUBSCRIPTION_SETUP', $body['paymentFlow']['type']);
        $this->assertSame('UPI_INTENT', $body['paymentFlow']['paymentMode']['type']);
        $this->assertSame('Android', $body['deviceContext']['deviceOS']);
    }

    public function test_standard_setup_hits_checkout_pay(): void
    {
        PhonePe::standard()->subscription()->setup(SubscriptionSetupRequest::fromArray([
            'merchantOrderId' => 'ORD_1', 'amount' => 100, 'merchantSubscriptionId' => 'SUB_1',
            'subscriptionType' => 'RECURRING', 'authWorkflowType' => 'TRANSACTION', 'amountType' => 'FIXED',
            'maxAmount' => 100, 'frequency' => 'MONTHLY', 'productType' => 'UPI_MANDATE',
            'redirectUrl' => 'https://x.test/ok', 'cancelRedirectUrl' => 'https://x.test/no', 'message' => null,
        ]));

        $this->assertStringEndsWith('/pg-sandbox/checkout/v2/pay', $this->lastUrl());
        $this->assertSame('SUBSCRIPTION_CHECKOUT_SETUP', $this->lastBody()['paymentFlow']['type']);
    }

    public function test_request_for_wrong_flow_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        PhonePe::standard()->subscription()->setup($this->customSetup());
    }

    public function test_standard_max_amount_is_capped_at_15000_rupees(): void
    {
        $data = [
            'merchantOrderId' => 'ORD_1', 'amount' => 100, 'merchantSubscriptionId' => 'SUB_1',
            'subscriptionType' => 'RECURRING', 'authWorkflowType' => 'TRANSACTION', 'amountType' => 'VARIABLE',
            'frequency' => 'MONTHLY', 'productType' => 'UPI_MANDATE',
            'redirectUrl' => 'https://x.test/ok', 'cancelRedirectUrl' => 'https://x.test/no', 'message' => null,
        ];

        $ok = SubscriptionSetupRequest::fromArray($data + ['maxAmount' => 1500000]);
        $this->assertSame(1500000, $ok->maxAmount);

        $this->expectException(ValidationException::class);
        SubscriptionSetupRequest::fromArray($data + ['maxAmount' => 1500001]);
    }

    public function test_x_merchant_id_header_not_sent_by_default(): void
    {
        PhonePe::custom()->subscription()->getStatus('SUB_1');

        $this->assertArrayNotHasKey('X-MERCHANT-ID', $this->headers[count($this->headers) - 1]);
    }

    public function test_x_merchant_id_header_sent_for_partner_on_both_flows(): void
    {
        config()->set('phonepe.partner.merchant_id', 'END_MERCHANT_1');

        PhonePe::standard()->subscription()->getStatus('SUB_1');
        PhonePe::custom()->redemption()->getNotificationStatus('ORD_1');
        PhonePe::standard()->refund()->getStatus('REF_1');

        $this->assertCount(3, $this->headers);
        foreach ($this->headers as $h) {
            $this->assertSame('END_MERCHANT_1', $h['X-MERCHANT-ID']);
            $this->assertStringStartsWith('O-Bearer ', $h['Authorization']);
        }
    }

    public function test_for_merchant_overrides_header_without_mutating_base_flow(): void
    {
        config()->set('phonepe.partner.merchant_id', 'DEFAULT_MERCHANT');

        $scoped = PhonePe::custom()->forMerchant('  MERCHANT_B ');
        $scoped->subscription()->getStatus('SUB_1');
        $this->assertSame('MERCHANT_B', $this->headers[count($this->headers) - 1]['X-MERCHANT-ID']);
        $this->assertSame('custom', $scoped->mode());
        $this->assertStringContainsString('/subscriptions/v2/', $this->lastUrl());

        PhonePe::custom()->subscription()->getStatus('SUB_1');
        $this->assertSame('DEFAULT_MERCHANT', $this->headers[count($this->headers) - 1]['X-MERCHANT-ID']);
    }

    public function test_for_merchant_works_without_default_and_can_be_rescoped(): void
    {
        $a = PhonePe::standard()->forMerchant('A');
        $a->refund()->getStatus('REF_1');
        $this->assertSame('A', $this->headers[count($this->headers) - 1]['X-MERCHANT-ID']);

        $a->forMerchant('B')->redemption()->getNotificationStatus('ORD_1');
        $this->assertSame('B', $this->headers[count($this->headers) - 1]['X-MERCHANT-ID']);
        $this->assertStringContainsString('/checkout/v2/', $this->lastUrl());

        PhonePe::standard()->subscription()->getStatus('SUB_1');
        $this->assertArrayNotHasKey('X-MERCHANT-ID', $this->headers[count($this->headers) - 1]);
    }

    public function test_for_merchant_rejects_empty_id(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        PhonePe::standard()->forMerchant('   ');
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('flowProvider')]
    public function test_execute_sends_only_merchant_order_id(string $flow): void
    {
        PhonePe::$flow()->redemption()->execute(
            \Kkxdev\PhonePe\DTO\Redemption\RedemptionExecuteRequest::fromArray(['merchantOrderId' => 'ORD_1'])
        );

        $this->assertSame(['merchantOrderId' => 'ORD_1'], $this->lastBody());
        $this->assertArrayNotHasKey('X-Idempotency-Key', $this->headers[count($this->headers) - 1]);
    }

    public function test_deprecated_idempotency_key_is_ignored_and_triggers_deprecation(): void
    {
        $deprecations = [];
        set_error_handler(function (int $no, string $msg) use (&$deprecations) {
            $deprecations[] = $msg;
            return true;
        }, E_USER_DEPRECATED);

        try {
            $req = new \Kkxdev\PhonePe\DTO\Redemption\RedemptionExecuteRequest('ORD_1', 'KEY_1');
        } finally {
            restore_error_handler();
        }

        $this->assertCount(1, $deprecations);
        PhonePe::standard()->redemption()->execute($req);
        $this->assertSame(['merchantOrderId' => 'ORD_1'], $this->lastBody());
        $this->assertArrayNotHasKey('X-Idempotency-Key', $this->headers[count($this->headers) - 1]);
    }

    public static function flowProvider(): array
    {
        return ['standard' => ['standard'], 'custom' => ['custom']];
    }

    public function test_redemption_status_dto_keeps_payment_details_and_flow(): void
    {
        $dto = \Kkxdev\PhonePe\DTO\Redemption\RedemptionStatusResponse::fromResponse([
            'merchantId' => 'M1', 'merchantOrderId' => 'ORD_1', 'orderId' => 'OMO1', 'state' => 'COMPLETED',
            'currency' => 'INR', 'amount' => 100, 'expireAt' => 1700000000000,
            'metaInfo' => ['udf1' => 'a'],
            'paymentFlow' => ['type' => 'SUBSCRIPTION_REDEMPTION', 'merchantSubscriptionId' => 'SUB_1', 'validUpto' => 5],
            'paymentDetails' => [
                ['transactionId' => 'TXN_OLD', 'state' => 'FAILED', 'timestamp' => 1000, 'errorCode' => 'X'],
                ['transactionId' => 'TXN_NEW', 'state' => 'COMPLETED', 'timestamp' => 2000,
                 'rail' => ['type' => 'UPI', 'utr' => 'U1']],
            ],
        ]);

        $this->assertTrue($dto->isCompleted());
        $this->assertSame('TXN_NEW', $dto->transactionId);
        $this->assertCount(2, $dto->paymentDetails);
        $this->assertSame('U1', $dto->paymentDetails[1]['rail']['utr']);
        $this->assertSame('SUB_1', $dto->paymentFlow['merchantSubscriptionId']);
        $this->assertSame('INR', $dto->currency);
        $this->assertSame(1700000000000, $dto->expireAt);
        $this->assertSame(['udf1' => 'a'], $dto->metaInfo);
        $this->assertArrayHasKey('paymentDetails', $dto->toArray());
        $this->assertArrayHasKey('paymentFlow', $dto->toArray());
    }

    public function test_order_status_dto_keeps_payment_flow(): void
    {
        $dto = \Kkxdev\PhonePe\DTO\Subscription\OrderStatusResponse::fromResponse([
            'orderId' => 'OMO1', 'merchantOrderId' => 'ORD_1', 'state' => 'COMPLETED', 'amount' => 100,
            'currency' => 'INR', 'paymentFlow' => ['subscriptionId' => 'OMS1'],
        ]);

        $this->assertSame('OMS1', $dto->paymentFlow['subscriptionId']);
        $this->assertSame('INR', $dto->currency);
    }

    public function test_custom_validation(): void
    {
        $this->expectException(ValidationException::class);

        $this->customSetup(['authWorkflowType' => 'PENNY_DROP', 'amount' => 100]);
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('pathProvider')]
    public function test_paths_per_flow(string $flow, string $call, string $method, string $suffix): void
    {
        $f = PhonePe::$flow();

        match ($call) {
            'status' => $f->subscription()->getStatus('SUB_1'),
            'cancel' => $f->subscription()->cancel('SUB_1'),
            'orderStatus' => $f->subscription()->getOrderStatus('ORD_1'),
            'redemptionStatus' => $f->redemption()->getStatus('ORD_1'),
            'notificationStatus' => $f->redemption()->getNotificationStatus('ORD_1'),
            'notify' => $f->redemption()->notify(RedemptionNotifyRequest::fromArray([
                'merchantOrderId' => 'ORD_1', 'amount' => 100, 'merchantSubscriptionId' => 'SUB_1',
            ])),
            'redeem' => $f->redemption()->execute(
                \Kkxdev\PhonePe\DTO\Redemption\RedemptionExecuteRequest::fromArray(['merchantOrderId' => 'ORD_1'])
            ),
        };

        [$m, $url] = $this->calls[count($this->calls) - 1];
        $this->assertSame($method, $m);
        $this->assertStringEndsWith('/pg-sandbox' . $suffix, $url);
    }

    public static function pathProvider(): array
    {
        return [
            'std status' => ['standard', 'status', 'GET', '/checkout/v2/subscriptions/SUB_1/status'],
            'cus status' => ['custom', 'status', 'GET', '/subscriptions/v2/SUB_1/status?details=true'],
            'std cancel' => ['standard', 'cancel', 'POST', '/checkout/v2/subscriptions/SUB_1/cancel'],
            'cus cancel' => ['custom', 'cancel', 'POST', '/subscriptions/v2/SUB_1/cancel'],
            'std order' => ['standard', 'orderStatus', 'GET', '/checkout/v2/order/ORD_1/status?details=true'],
            'cus order' => ['custom', 'orderStatus', 'GET', '/subscriptions/v2/order/ORD_1/status?details=true'],
            'std redemption status' => ['standard', 'redemptionStatus', 'GET', '/checkout/v2/order/ORD_1/status?details=true'],
            'cus redemption status' => ['custom', 'redemptionStatus', 'GET', '/subscriptions/v2/order/ORD_1/status?details=true'],
            'std notif status' => ['standard', 'notificationStatus', 'GET', '/checkout/v2/order/ORD_1/status'],
            'cus notif status' => ['custom', 'notificationStatus', 'GET', '/subscriptions/v2/order/ORD_1/status'],
            'std notify' => ['standard', 'notify', 'POST', '/checkout/v2/subscriptions/notify'],
            'cus notify' => ['custom', 'notify', 'POST', '/subscriptions/v2/notify'],
            'std redeem' => ['standard', 'redeem', 'POST', '/checkout/v2/subscriptions/redeem'],
            'cus redeem' => ['custom', 'redeem', 'POST', '/subscriptions/v2/redeem'],
        ];
    }

    public function test_notify_payment_flow_type_differs_per_flow(): void
    {
        $req = RedemptionNotifyRequest::fromArray([
            'merchantOrderId' => 'ORD_1', 'amount' => 100, 'merchantSubscriptionId' => 'SUB_1',
        ]);

        PhonePe::standard()->redemption()->notify($req);
        $this->assertSame('SUBSCRIPTION_CHECKOUT_REDEMPTION', $this->lastBody()['paymentFlow']['type']);

        PhonePe::custom()->redemption()->notify($req);
        $this->assertSame('SUBSCRIPTION_REDEMPTION', $this->lastBody()['paymentFlow']['type']);
    }
}
