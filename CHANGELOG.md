# Changelog

All notable changes to `laravel-phonepe-autopay` will be documented in this file.

## [1.4.4] - 2026-12-21

### Fixed
- `WebhookEvent::isSubscriptionSetupCompleted()` / `isSubscriptionSetupFailed()` now also match the Standard Checkout events `checkout.order.completed` / `checkout.order.failed`. Previously they only matched the Custom Checkout names (`subscription.setup.order.*`), so standard-checkout setup webhooks were silently missed.

### Added
- `WebhookEvent::isCheckoutOrderCompleted()` / `isCheckoutOrderFailed()` for matching the standard events specifically.

## [1.4.3] - 2026-12-21

### Fixed
- `RedemptionStatusResponse` no longer drops `paymentDetails`, `paymentFlow`, `currency`, `metaInfo`, `expireAt`, `detailedErrorCode` and `merchantId`. `transactionId` now falls back to the most recent `paymentDetails[*].transactionId` (the API does not return it at top level). Added `isPending()`.
- `OrderStatusResponse` now keeps `paymentFlow`, `currency` and `merchantId` (it previously kept `paymentDetails` but dropped these).
- All new constructor parameters are optional and appended, so existing callers are unaffected.

## [1.4.2] - 2026-12-21

### Fixed
- Execute Redemption no longer sends an undocumented `idempotencyKey` (request body) or `X-Idempotency-Key` header. PhonePe's docs for both checkout flows specify only `merchantOrderId` (the same value used in Notify). `RedemptionExecuteRequest`'s `$idempotencyKey` constructor argument is deprecated, ignored, and triggers `E_USER_DEPRECATED`. Note that `fromArray()` never read the key, so README/guide examples using it had no effect.

## [1.4.1] - 2026-12-21

### Changed
- README: tidied the version banner and added a separate upgrade warning for users coming from 1.1.x. No code changes.

## [1.4.0] - 2026-12-21

### Added
- `PhonePe::standard()->forMerchant($id)` / `PhonePe::custom()->forMerchant($id)`: per-request `X-MERCHANT-ID` override for partners serving multiple end merchants. Returns a scoped copy of the flow; the base flow and shared OAuth token are unaffected. `AuthApi::withPartnerMerchantId()` supports it.

## [1.3.0] - 2026-12-21

### Added
- Partner integration support: set `PHONEPE_PARTNER_MERCHANT_ID` (`phonepe.partner.merchant_id`) to send the `X-MERCHANT-ID` header on all subscription, redemption and refund calls in both checkout flows. Not sent on the OAuth token call or when unset.

### Changed
- `AuthApi` is now registered as a shared singleton by concrete class and exposes `getRequestHeaders()`; the API classes use it for their headers.

## [1.2.1] - 2026-12-21

### Fixed
- Standard setup `maxAmount` validation now enforces PhonePe's documented limit of 1,500,000 paise (₹15,000). It previously compared against 150,000,000 paise, so over-limit requests passed local validation and were only rejected by PhonePe. Requests above the limit now throw `ValidationException`.

## [1.2.0] - 2026-12-21

### Added
- Separate access points for each PhonePe checkout flow: `PhonePe::standard()` (hosted checkout, `/checkout/v2/*`) and `PhonePe::custom()` (UPI intent, `/subscriptions/v2/*`), each exposing `auth()`, `subscription()`, `redemption()`, `refund()`
- `CustomSubscriptionSetupRequest` (POST `/subscriptions/v2/setup`, UPI_INTENT + deviceContext)
- `redemption()->getNotificationStatus()`
- Standard checkout webhook events `checkout.order.completed` / `checkout.order.failed`
- `BIMONTHLY` and `ON_DEMAND` frequencies for standard setup

### Changed
- Top-level `PhonePe::subscription()/redemption()/refund()/auth()` are deprecated aliases of the standard flow. **Behaviour change:** subscription status, cancel, notify, redeem and redemption order status previously hit `/subscriptions/v2/*` (custom paths) even though setup used standard checkout; they now use the matching standard `/checkout/v2/*` paths. Use `PhonePe::custom()` to keep the old paths.
- `SubscriptionApiInterface::setup()` accepts `SubscriptionSetupRequestInterface`; a request built for one flow is rejected by the other.
- `PhonePeManager` constructor now takes the two `CheckoutFlow` objects.

## [1.1.1] - 2026-10-25

### Changed
- Re-release of 1.1.0 so Packagist picks up the final documentation (Laravel 13 install guide and release notes); no code changes

## [1.1.0] - 2026-10-25

### Added
- Laravel 13 support (`illuminate/*` ^13.0, `orchestra/testbench` ^11.0, PHPUnit ^12.0)
- Version compatibility table and per-version usage notes in README

### Fixed
- Feature tests: use `test_` method prefix (PHPUnit 12 no longer supports `@test` docblocks), added missing `message` field and corrected cancel mock

## [1.0.0] - 2025-01-19

### Added
- Initial release of PhonePe AutoPay Laravel SDK
- Complete PhonePe Payment Gateway integration with AutoPay (Recurring Payments) support
- Authentication API with OAuth token management and auto-refresh
- Subscription lifecycle management:
    - Setup subscription with auto-debit authorization
    - Check subscription status
    - Check order status
    - Cancel subscription
    - Pause subscription
    - Revoke subscription
- Redemption (recurring charge) management:
    - Notify redemption (24-hour notice)
    - Execute redemption
    - Check redemption status
- Refund management:
    - Create refund
    - Check refund status
- Webhook handler with signature verification
- Enterprise resilience patterns:
    - Exponential backoff retry policy with jitter
    - Circuit breaker pattern (CLOSED/OPEN/HALF_OPEN states)
    - Configurable failure thresholds and cooldown periods
- HTTP client abstraction with Guzzle adapter
- DTO pattern for type-safe data transfer
- Service layer architecture
- Token caching with TTL management
- Environment resolver (sandbox/production)
- Comprehensive exception handling:
    - PhonePeException (base)
    - AuthenticationException
    - ApiException
    - NetworkException
    - ValidationException
    - WebhookVerificationException
    - CircuitBreakerException
- Laravel service provider with auto-discovery
- Facade support for easy access
- PSR-4 autoloading
- Comprehensive configuration file
- Full test suite

### Supported Endpoints
- POST `/v1/recurring/auth/token` - OAuth token
- POST `/v1/recurring/subscription/setup` - Setup subscription
- GET `/v1/recurring/subscription/status/{merchantSubscriptionId}` - Subscription status
- GET `/v1/recurring/order/status/{merchantOrderId}` - Order status
- POST `/v1/recurring/subscription/cancel/{merchantSubscriptionId}` - Cancel subscription
- POST `/v1/recurring/subscription/pause/{merchantSubscriptionId}` - Pause subscription
- POST `/v1/recurring/subscription/revoke/{merchantSubscriptionId}` - Revoke subscription
- POST `/v1/recurring/redemption/notify` - Notify redemption
- POST `/v1/recurring/redemption/execute` - Execute redemption
- GET `/v1/recurring/redemption/status/{merchantOrderId}` - Redemption status
- POST `/v1/recurring/refund` - Create refund
- GET `/v1/recurring/refund/status/{merchantRefundId}` - Refund status

### Requirements
- PHP 8.0 or higher
- Laravel 8.x through 12.x
- Guzzle HTTP Client (via Laravel)
- PSR Log Interface

### Design Patterns Implemented
1. **Adapter Pattern** - HTTP client abstraction
2. **Strategy Pattern** - Retry policies
3. **Factory Pattern** - DTO creation
4. **Interface Segregation** - API contracts
5. **Service Layer Pattern** - Business logic encapsulation
6. **Repository Pattern** - Data access (for application integration)
7. **Circuit Breaker Pattern** - Fault tolerance
8. **Builder Pattern** - Endpoint construction
9. **Facade Pattern** - Laravel integration
10. **DTO Pattern** - Type-safe data transfer
11. **Dependency Injection** - Constructor injection throughout

### Documentation
- Complete README with usage examples
- Installation guide
- Implementation summary
- Update summary
- API reference
- Configuration guide
- Testing guide

### License
MIT License

---

## Release Notes

### v1.0.0 - Initial Production Release

This is the first stable release of the PhonePe AutoPay Laravel SDK. It provides a complete, production-ready integration with PhonePe Payment Gateway's AutoPay (Recurring Payments) system.

**Key Features:**
- ✅ Full API coverage for PhonePe AutoPay
- ✅ Enterprise-grade resilience patterns
- ✅ Type-safe DTOs
- ✅ Comprehensive exception handling
- ✅ OAuth token auto-management
- ✅ Webhook signature verification
- ✅ PSR-compliant logging
- ✅ Laravel 8.x - 12.x support
- ✅ PHP 8.0 - 8.4 support

**Compatibility:**
- Laravel: 8.x, 9.x, 10.x, 11.x, 12.x
- PHP: 8.0, 8.1, 8.2, 8.3, 8.4

**Installation:**
```bash
composer require kkxdev/laravel-phonepe-autopay
```

**Quick Start:**
```php
use Kkxdev\PhonePe\Api\V1\SubscriptionApi;

$subscriptionApi = app(SubscriptionApi::class);
$response = $subscriptionApi->setupSubscription($request);
```

For detailed documentation, see [README.md](README.md).

