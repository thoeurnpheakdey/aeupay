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

- `POST /api/payment-orders/{payment_order_id}/payway` generates a live PayWay KHQR checkout through the private gateway.
- `GET /api/payment-orders/{payment_order_id}/payway/status` polls the private gateway and settles an approved payment.
- `POST /api/payway/webhook` accepts signed PayWay notifications.

Configure `aba_api_url`, `aba_payway_link`, and `aba_api_key` in Settings. The
API URL is the private PayWay gateway, and the API key is sent as `X-API-Key`.
The gateway creates a session containing `qr_string`, `client_id`, and an
encrypted status token. PayWay links must use `https://link.payway.com.kh`.

The optional webhook signature must be an HMAC-SHA512
of the raw request body in `X-PayWay-Signature` or `X-Signature`. A webhook
never settles an order by itself; the application checks PayWay again and
matches transaction ID, local order ID, amount, and currency first.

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
