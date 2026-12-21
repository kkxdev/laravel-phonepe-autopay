<?php

declare(strict_types=1);

namespace Kkxdev\PhonePe\Tests\Unit\DTO;

use Kkxdev\PhonePe\DTO\Webhook\WebhookEvent;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class WebhookEventTest extends TestCase
{
    private function event(string $name): WebhookEvent
    {
        return WebhookEvent::fromPayload(['event' => $name, 'payload' => ['state' => 'COMPLETED']]);
    }

    #[DataProvider('completedNames')]
    public function test_setup_completed_matches_both_flows(string $name): void
    {
        $e = $this->event($name);

        $this->assertTrue($e->isSubscriptionSetupCompleted());
        $this->assertFalse($e->isSubscriptionSetupFailed());
    }

    #[DataProvider('failedNames')]
    public function test_setup_failed_matches_both_flows(string $name): void
    {
        $e = $this->event($name);

        $this->assertTrue($e->isSubscriptionSetupFailed());
        $this->assertFalse($e->isSubscriptionSetupCompleted());
    }

    public function test_checkout_order_helpers_are_standard_only(): void
    {
        $this->assertTrue($this->event('checkout.order.completed')->isCheckoutOrderCompleted());
        $this->assertTrue($this->event('checkout.order.failed')->isCheckoutOrderFailed());
        $this->assertFalse($this->event('subscription.setup.order.completed')->isCheckoutOrderCompleted());
        $this->assertFalse($this->event('subscription.setup.order.failed')->isCheckoutOrderFailed());
    }

    public function test_unrelated_events_do_not_match_setup(): void
    {
        $e = $this->event('subscription.redemption.order.completed');

        $this->assertFalse($e->isSubscriptionSetupCompleted());
        $this->assertFalse($e->isSubscriptionSetupFailed());
    }

    public static function completedNames(): array
    {
        return ['standard' => ['checkout.order.completed'], 'custom' => ['subscription.setup.order.completed']];
    }

    public static function failedNames(): array
    {
        return ['standard' => ['checkout.order.failed'], 'custom' => ['subscription.setup.order.failed']];
    }
}
