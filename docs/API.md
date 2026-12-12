# GasDelivery API (v1)

Base URL: `http://<host>/api` (Android emulator: `http://10.0.2.2:8000/api/`)

## Conventions

- **Headers:** `Accept: application/json`. Authenticated calls also send `Authorization: Bearer <token>`.
- **Envelope:** every response has the same shape.
  ```json
  { "success": true, "message": "Optional human message", "data": { } }
  ```
- **Errors:**

  | Status | Meaning | Body |
  |---|---|---|
  | 401 | Missing, invalid or expired token | `{ "success": false, "message": "Unauthenticated." }` |
  | 403 | Wrong role or account deactivated | `{ "success": false, "message": "..." }` |
  | 404 | Not found, or not your order | `{ "success": false, "message": "Resource not found." }` |
  | 422 | Validation failed or a business rule was broken | `{ "success": false, "message": "...", "errors": { "field": ["..."] } }` (`errors` is only present for validation) |
  | 429 | Rate limited | `{ "success": false, "message": "Too many requests. Please slow down." }` |
- **Formats:** money is a JSON number in BDT. Timestamps are ISO-8601 in Asia/Dhaka time. Phones are normalized to `01XXXXXXXXX`.
- **Order identifiers:** an order is always addressed by its `code`, e.g. `GD-261211-0042`.

## Endpoints

| # | Method | Path | Auth | Rate limit |
|---|---|---|---|---|
| 1 | GET | `/health` | none | 60/min |
| 2 | POST | `/v1/rider/auth/login` | none | 5/min per phone, 20/min per IP |
| 3 | POST | `/v1/rider/auth/logout` | rider | 60/min |
| 4 | GET | `/v1/rider/me` | rider | 60/min |
| 5 | GET | `/v1/rider/summary/today` | rider | 60/min |
| 6 | POST | `/v1/rider/duty/start` | rider | 60/min |
| 7 | POST | `/v1/rider/duty/end` | rider | 60/min |
| 8 | POST | `/v1/rider/locations` | rider (on duty) | 30/min |
| 9 | GET | `/v1/rider/orders?status=active\|completed&date=YYYY-MM-DD&page=N` | rider | 60/min |
| 10 | GET | `/v1/rider/orders/{code}` | rider | 60/min |
| 11 | POST | `/v1/rider/orders/{code}/start` | rider | 60/min |
| 12 | POST | `/v1/rider/orders/{code}/deliver` | rider | 20/min |
| 13 | GET | `/v1/products` | any token | 60/min |

---

### 2. Login
```json
// Request
{ "phone": "01710000001", "password": "Rider@123", "device_name": "Pixel 8" }

// 200
{ "success": true, "message": "Welcome back, Rahim!", "data": {
    "token": "1|gd_abc...", "token_type": "Bearer", "expires_at": "2026-12-18T21:00:00+06:00",
    "rider": { "id": 3, "name": "Rahim", "phone": "01710000001", "is_on_duty": false, "duty_started_at": null, "cash_in_hand": 0 }
} }
```
A wrong phone or password returns 422 with `errors.phone`. Logging in again from the same `device_name` replaces that device's old token. Tokens expire after 7 days.

### 4. Me
`data` is the same object as `rider` in the login response.

### 5. Today's summary
```json
{ "deliveries": 6, "active_orders": 2, "cash_collected": 8700, "bkash_collected": 2900, "cash_in_hand": 8700, "empty_cylinders_received": 5 }
```

### 6–7. Duty start and end
Both return the rider profile. Calling either one twice is safe.

### 8. Locations (batch)
```json
{ "points": [
  { "lat": 23.7461, "lng": 90.3742, "accuracy": 8.5, "speed": 4.2, "heading": 120, "recorded_at": "2026-12-11T21:00:05+06:00" }
] }
```
- Send 1–50 points per call. Only `lat` and `lng` are required.
- Returns `{ "saved": 1 }`.
- Returns 422 if the rider is off duty.

### 9–10. Orders
Each order looks like this:
```json
{
  "code": "GD-261211-0042",
  "status": "assigned",               // pending | assigned | out_for_delivery | delivered | cancelled
  "status_label": "Assigned",
  "payment_status": "unpaid",         // unpaid | pending_verification | paid | rejected
  "payment_status_label": "Unpaid",
  "payment_method": null,             // cash | bkash | null
  "customer": { "name": "Ayesha Rahman", "phone": "01811000001", "alt_phone": null },
  "delivery": { "address": "House 12, Road 7, Dhanmondi", "area": "Dhanmondi", "landmark": "Near Rapa Plaza", "lat": 23.7461, "lng": 90.3742 },
  "items": [
    { "name": "Bashundhara 12 kg Refill", "type": "refill", "type_label": "Refill", "unit_price": 1450, "quantity": 2, "line_total": 2900 }
  ],
  "totals": { "subtotal": 2900, "delivery_fee": 50, "discount": 0, "total": 2950, "amount_paid": 0, "amount_due": 2950 },
  "empty_cylinders_expected": 2,
  "empty_cylinders_received": null,
  "notes": "Call before arriving",
  "rider_notes": null,
  "payment": null,                    // or { method, amount, status, status_label, bkash_trx_id, collected_at, rejection_reason }
  "timeline": { "created_at": "...", "assigned_at": "...", "out_for_delivery_at": null, "delivered_at": null, "cancelled_at": null }
}
```
- `status=active` (the default) returns `data: [Order, ...]`. Orders already out for delivery come first.
- `status=completed` is paginated and returns `data: { items: [Order, ...], meta: { current_page, last_page, per_page, total } }`.

### 11. Start delivery
Returns the order with `status: "out_for_delivery"`. Calling it twice is safe.

### 12. Deliver and collect payment
```json
// Cash
{ "payment_method": "cash", "amount": 2950, "empty_cylinders_received": 2, "rider_notes": "Left with guard" }
// bKash
{ "payment_method": "bkash", "amount": 2950, "bkash_trx_id": "9JK7ABCD12", "bkash_sender": "01811000001", "empty_cylinders_received": 2 }
```
- Returns the delivered order.
- **Cash:** the order becomes `payment_status: "paid"`, and the amount is added to the rider's `cash_in_hand`.
- **bKash:** the order becomes `payment_status: "pending_verification"` until an admin verifies it in the dashboard.
- `bkash_trx_id` must be 8–12 letters or digits and must not have been used before.

### 13. Products
Returns a list like `[{ "id", "type", "type_label", "name", "brand", "size_kg", "price", "price_updated_at" }]`, where `price` is today's price.
