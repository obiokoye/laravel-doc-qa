# Kora Delivery API Guide

This guide is for merchants integrating with the fictional Kora Logistics delivery API. Sample data for the Laravel Doc Q&A demo.

## Authentication

Every request needs an API key in the `Authorization: Bearer <key>` header. Create keys in the merchant dashboard under Settings → API keys. Test keys start with `kora_test_` and never create real deliveries; live keys start with `kora_live_`. Rotate a key immediately if it is exposed: the old key keeps working for 1 hour after rotation so you can deploy the new one.

## Rate limits

The API allows 120 requests per minute per API key. Above that you get HTTP 429 with a `Retry-After` header in seconds. Bulk delivery creation (`POST /v1/deliveries/bulk`) counts as one request and accepts up to 100 deliveries.

## Creating a delivery

Send `POST /v1/deliveries` with the pickup address, drop-off address, recipient phone number and parcel size (`small`, `medium` or `large`). Pass an `Idempotency-Key` header so retries never create a duplicate delivery; keys are remembered for 24 hours. The response includes a `tracking_code` like `KR-7Q2M9` and an estimated delivery window.

## Webhooks

Kora sends webhooks for `delivery.picked_up`, `delivery.delivered` and `delivery.failed`. Each webhook is signed with HMAC-SHA256 in the `Kora-Signature` header using your webhook secret; reject any request whose signature does not match. Respond with a 2xx status within 10 seconds. Failed webhooks are retried 6 times with exponential backoff over about 12 hours.

## Errors

Errors return JSON with `code` and `message` fields. `invalid_address` means the address could not be geocoded inside our Lagos coverage area. `insufficient_balance` means your prepaid wallet is too low; top up in the dashboard. Do not retry 4xx errors without changing the request.
