# CAC diaspora checkout release

The prior CAC customer journey release is deployed per the operator's terminal confirmation. This release changes future quotations only. No existing application, invoice or payment is repriced.

## Admin activation
Services > Business Registration > International registration pricing. Proposed USD service rates: business name 99, extra partner 39, private Ltd 129, growth company 249, extra director 25. Enable fixed tariffs only after confirming the cost, tax and mandatory fees. Optional office and privacy extras use configured FX. Legacy multiplier remains active until fixed tariff is enabled. Residence on authenticated account determines market; IP country only hints public browsing prices.

## Stripe local currency
Official hosted checkout reference: https://docs.stripe.com/payments/currencies/localize-prices/adaptive-pricing?payment-ui=stripe-hosted
USD must be a settlement currency for the merchant. Stripe chooses eligible presentment currency and displays the conversion fee before confirmation. The stored invoice, payment and independent gateway verification remain USD. Restrict new localized CAC sessions to card payments; delayed local methods are outside this release.

Sandbox acceptance: in an isolated test portal with test credentials and no real customer data, create paid-path test applications with emails test+location_ES@example.com and test+location_GB@example.com. Use Stripe test cards, verify displayed EUR/GBP and original USD option, validate signed callback and webhook, verify one payment and one notification, confirm no duplicate intake forms. Check incorrect amounts and duplicate events are rejected or idempotent. Only activate in live admin after merchant settlement currency, sandbox, and webhook verification. No live charge was performed.

## Pending
Background mobile push requires consent, service worker, per-device subscription, secure VAPID keys and a durable delivery worker with unsubscribe and logout controls. The existing foreground notification bell and email outbox are not background push. SCUML or other specialist service rates require separate cost review. 
