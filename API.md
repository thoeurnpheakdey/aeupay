# Payment Gateway API

All endpoints return JSON. Protected endpoints require:

```http
Authorization: Bearer <access_token>
Accept: application/json
```
## Authentication

- `POST /api/auth/login` — body: `email`, `password`
- `GET /api/auth/me`
- `POST /api/auth/logout`

## Payment orders

- `GET /api/payment-orders`
- `POST /api/payment-orders`
- `GET /api/payment-orders/{payment_order_id}`
- `PUT|PATCH /api/payment-orders/{payment_order_id}`
- `DELETE /api/payment-orders/{payment_order_id}`

Create example:

```json
{
  "student_id": "STU-0001",
  "payment_type": "parking",
  "amount": 10,
  "currency": "USD",
  "description": "November parking fee",
  "khqr_text": null,
  "qr_photo_url": null,
  "qr_code_url": null,
  "payment_url": null,
  "expires_at": "2026-11-10T18:00:00+07:00"
}
```

Allowed payment types: `leave_request`, `parking`.

Allowed statuses: `draft`, `pending`, `expired`, `cancelled`, `success`.

List filters: `status`, `payment_type`, `from`, `to`, `per_page`.

Additional filters: `search` and exact encrypted `student_id` lookup.

When `khqr_text` is supplied, the response includes generated `qr_photo_url`
and `qr_code_url` values. `GET /api/payment-orders/{payment_order_id}/qr`
returns a scannable PNG image.

### PayWay KHQR checkout

- `POST /api/payment-orders/{payment_order_id}/payway` calls ABA's official QR API and returns a live KHQR.
- `GET /api/payment-orders/{payment_order_id}/payway/status` calls ABA's signed Check Transaction API and settles an approved payment.
- `POST /api/payway/webhook` accepts ABA payment notifications as verification triggers.

Configure `aba_merchant_id`, `aba_api_key`, and `aba_environment` in Settings.
The API base URL can remain empty to use ABA's official sandbox or production
endpoint. Requests are signed with HMAC-SHA512. The production server domain or
IP must be whitelisted by ABA PayWay.

`aba_payway_link` stores the secure `https://link.payway.com.kh/...` merchant
link and exposes it as the optional Open PayWay action alongside the generated QR.
When Merchant ID/API key are not configured, the application generates a QR
containing this PayWay Link. Link-only payments require manual confirmation;
the application never marks them paid without a verified provider response.

A webhook never settles an order by itself. The application always checks
PayWay again and matches transaction ID, amount, and currency first.

## Payment types

- `GET /api/payment-types`
- `POST /api/payment-types`
- `PUT /api/payment-types/{id}`

Types are stored in the database. The default types are `leave_request`
(`សុំច្បាប់`) and `parking` (`បង់ចំណត`).

## Reports

- `GET /api/reports/summary?from=2026-11-01&to=2026-11-30`
- `GET /api/reports/student?student_id=STU-0001`

Summary filters: `from`, `to`, `status`, `payment_type`, and `student_id`.

## ABA settings

- `GET /api/settings`
- `PUT /api/settings`

Accepted setting keys include ABA merchant/API credentials, public/private
keys, webhook URL, sandbox/production environment, default currency, payment
expiration minutes, system name, and support email. Secret values are encrypted
in the database and masked in API responses.

## First administrator

Set `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` in `.env`, then run:

```bash
php artisan db:seed
```

Remove `ADMIN_PASSWORD` from `.env` after the account is created.
# Private Gateway API

AEUPay is a private central payment gateway. Create one API client per trusted external system from **Admin → Settings → API Integrations**. The API key and webhook secret are displayed once. Never put either value in browser-side code.

## Create a payment order

`POST /api/gateway/payment-orders` with header `X-API-Key: aeu_...`

```json
{
  "external_order_id": "LEAVE-2026-001",
  "student_id": "STU-001",
  "payment_type": "leave_request",
  "amount": 2.50,
  "currency": "USD",
  "description": "Student leave request fee"
}
```

The response contains `payment_order_id`, `checkout_url`, and `qr_url`. Redirect the user to `checkout_url`. Repeating the same `external_order_id` for the same API client is idempotent and does not create another payment.

## Signed payment link (no API request required)

An integration may redirect a browser directly to:

`GET /connect/{client_code}/pay`

Required query parameters are `external_order_id`, `student_id`, `payment_type`,
`amount`, `currency`, `description`, `expires`, and `signature`. `expires` is a
Unix timestamp no more than 15 minutes in the future. Build the signature from
the first seven fields in that exact order using RFC 3986 query encoding, then
calculate a lowercase HMAC-SHA512 hex digest with the client's webhook secret.
The API key is never included in this browser URL.

```php
$params = [
    'external_order_id' => 'LEAVE-2026-001',
    'student_id' => 'STU-001',
    'payment_type' => 'leave_request',
    'amount' => '1.00',
    'currency' => 'USD',
    'description' => 'Digital leave request',
    'expires' => (string) (time() + 300),
];
$params['signature'] = hash_hmac(
    'sha512',
    http_build_query($params, '', '&', PHP_QUERY_RFC3986),
    $_ENV['AEUPAY_WEBHOOK_SECRET']
);
$url = 'https://aeupay.navaseal.site/connect/leave_system/pay?'
    .http_build_query($params, '', '&', PHP_QUERY_RFC3986);
```

AEUPay validates the signature and expiry, creates the idempotent payment order,
generates its KHQR, and redirects the student to the hosted checkout page.

## Check status

`GET /api/gateway/payment-orders/{payment_order_id}` with the same `X-API-Key` header. A client can only read its own orders.

## Signed payment callback

After a payment succeeds, AEUPay sends JSON to the configured callback URL. Verify `X-AEUPay-Signature` as a lowercase HMAC-SHA512 hex digest of the exact raw request body using the client's webhook secret. The event name is also sent in `X-AEUPay-Event`.

```json
{
  "event": "payment.success",
  "payment_order_id": "...",
  "external_order_id": "LEAVE-2026-001",
  "status": "success",
  "amount": "2.50",
  "currency": "USD",
  "paid_at": "2026-11-17T16:00:00+07:00"
}
```
