# Notification Service

A microservice for **mass SMS / Email delivery** built around a message broker.
It accepts broadcast requests over HTTP, prioritizes critical (transactional)
traffic over bulk (marketing) traffic, guarantees reliable delivery with retries,
is idempotent against duplicate requests, and exposes full per-subscriber
delivery history.

Built with **Laravel 11 · PostgreSQL · RabbitMQ · Redis**, fully containerized —
the entire stack starts with a single `docker compose up`.

---

## Table of contents

- [Architecture](#architecture)
- [How the requirements are met](#how-the-requirements-are-met)
- [Tech stack](#tech-stack)
- [Quick start (one command)](#quick-start-one-command)
- [API](#api)
- [Trying it out](#trying-it-out)
- [Running the tests](#running-the-tests)
- [Configuration](#configuration)
- [Project layout](#project-layout)
- [Submitting / pushing to GitHub](#submitting--pushing-to-github)

---

## Architecture

```
                         ┌───────────────────────────────────────────────┐
   POST /notifications   │                  API (php-fpm)                 │
  ──────────────────────▶│  • validate request                           │
   Idempotency-Key       │  • idempotency check (Redis)                  │
                         │  • persist Batch + Notifications (Postgres)    │
                         │  • publish one job per recipient (RabbitMQ)    │
                         └───────────────┬───────────────────────────────┘
                                         │ publish (priority routing)
                       ┌─────────────────┴──────────────────┐
                       ▼                                     ▼
            ┌────────────────────┐               ┌────────────────────┐
            │ queue:transactional│   drained     │  queue:marketing   │
            │   (high priority)  │   first       │     (bulk)         │
            └─────────┬──────────┘               └─────────┬──────────┘
                      └───────────────┬─────────────────────┘
                                      ▼
                         ┌─────────────────────────────┐
                         │       Worker (queue:work)    │
                         │  --queue=transactional,      │
                         │          marketing           │
                         │  • Redis lock (exactly-once) │
                         │  • status guard (Postgres)   │
                         │  • rate limit (Redis)        │
                         │  • call provider gateway     │
                         │  • retry on transient error  │
                         └──────────────┬───────────────┘
                                        │ send()                ┌──────────────┐
                                        ├──────────────────────▶│ Mock SMS gw  │
                                        │                       ├──────────────┤
                                        │                       │ Mock Email gw│
                                        │  async delivery       └──────┬───────┘
                                        │  receipt (DLR)               │
                                        ▼                              │
                  POST /providers/delivery-receipts ◀─────────────────┘
                         (updates status: delivered / rejected)
```

**Status lifecycle**

```
queued ──▶ sent ──▶ delivered
   │         │
   └─────────┴────▶ rejected   (invalid recipient, provider refusal,
                                retries exhausted, or negative receipt)
```

- **API container** (`app`, behind `nginx`) — accepts requests, persists rows,
  publishes work to RabbitMQ. Does no sending itself.
- **Worker container** (`worker`) — a Laravel queue worker that consumes the
  broker, calls the provider gateways, drives the status machine, and retries.
- **Mock gateways** — stub SMS/Email providers (`app/Gateways`) that simulate the
  real world: transient outages (retried), permanent rejections, and an
  asynchronous delivery receipt that confirms or fails the message.

---

## How the requirements are met

| Requirement | Implementation |
|---|---|
| **Mass dispatch API** | `POST /api/v1/notifications` — channel + message + `recipient_ids[]`. One `Notification` row and one broker message per recipient. |
| **Traffic prioritization** | Two RabbitMQ queues, `transactional` and `marketing`. The worker runs `queue:work --queue=transactional,marketing`, which **fully drains `transactional` before touching `marketing`** — critical messages overtake bulk sends. |
| **Delivery statuses** | `queued → sent → delivered / rejected`, persisted on each `Notification` plus an append-only `notification_events` history table. Queried via `GET /api/v1/subscribers/{id}/notifications`. |
| **Persistence (broker)** | RabbitMQ durable queues + persistent messages — the queue survives a broker restart. State of record lives in PostgreSQL. |
| **At-least-once** | Standard broker semantics: a job is only acknowledged after it is processed; a crash mid-processing redelivers the message. |
| **Exactly-once (business logic)** | Each redelivery re-checks the row inside a transaction: a notification that already left `queued` is **not sent again** (status guard), protected by a short Redis lock against concurrent workers. The delivery-receipt path is guarded the same way (a duplicate/late receipt is a no-op). |
| **Retries** | Transient gateway failures are retried with back-off (`config/notifications.php`). A business `attempts` counter caps real send attempts and moves the message to `rejected` once exhausted. |
| **Idempotency / dedup** | Optional `Idempotency-Key` header → Redis maps the key to the original batch, so a replayed request returns the same batch (HTTP 200) and dispatches nothing new. Backed by a DB unique constraint (`dedup_key`) as defense-in-depth. |
| **Integration tests** | The full chain is tested: HTTP request → queue → worker → provider gateway → status change in the DB. See [Running the tests](#running-the-tests). |
| **Cloud Native** | One Dockerfile, one `docker compose up`; DB, broker, cache, API and worker all come up together. |
| **Mock gateways** | `MockSmsGateway` / `MockEmailGateway` — no real provider needed. |

---

## Tech stack

- **PHP 8.3 / Laravel 11** — API + queue worker
- **PostgreSQL 16** — system of record
- **RabbitMQ 3.13** — message broker (priority via dedicated queues), via
  [`vladimir-yuldashev/laravel-queue-rabbitmq`](https://github.com/vyuldashev/laravel-queue-rabbitmq)
- **Redis 7** — idempotency keys, processing locks, rate limiting
- **nginx** — reverse proxy in front of php-fpm
- **PHPUnit** — integration & unit tests

---

## Quick start (one command)

**Prerequisite:** Docker + Docker Compose.

```bash
docker compose up --build
```

That builds the image, starts PostgreSQL, RabbitMQ, Redis, runs database
migrations (the one-shot `migrate` service), then starts the API, nginx and the
queue worker.

Once it is up:

| What | URL |
|---|---|
| API base | http://localhost:8080/api/v1 |
| Swagger UI (interactive docs) | http://localhost:8080/docs |
| OpenAPI spec | http://localhost:8080/openapi.yaml |
| RabbitMQ management UI | http://localhost:15672  (guest / guest) |
| Health check | http://localhost:8080/api/v1/health |

Watch the pipeline work:

```bash
docker compose logs -f worker
```

Stop everything:

```bash
docker compose down          # keep data
docker compose down -v        # also wipe the Postgres volume
```

---

## API

Base URL: `http://localhost:8080/api/v1`

| Method | Path | Description |
|---|---|---|
| `POST` | `/notifications` | Launch a mass broadcast. Optional `Idempotency-Key` header. |
| `GET`  | `/notifications/{id}` | Single notification with full status history. |
| `GET`  | `/subscribers/{subscriber}/notifications` | A subscriber's notifications (history + current status). Filter with `?status=` and `?per_page=`. |
| `GET`  | `/batches/{batch}` | Aggregate status counts for a broadcast. |
| `POST` | `/providers/delivery-receipts` | Provider DLR webhook (idempotent). |
| `GET`  | `/health` | Liveness / dependency check. |

Full schemas, examples and a "Try it out" console are in **Swagger UI**
(`/docs`). A **Postman collection** is at
[`docs/postman_collection.json`](docs/postman_collection.json).

---

## Trying it out

**1. Send a transactional broadcast (idempotent):**

```bash
curl -i -X POST http://localhost:8080/api/v1/notifications \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: order-12345" \
  -d '{
        "channel": "sms",
        "priority": "transactional",
        "message": "Your access code is 4321",
        "recipient_ids": ["sub_1001", "sub_1002"]
      }'
```

Response (`202 Accepted`):

```json
{
  "batch_id": "9b1c...",
  "channel": "sms",
  "priority": "transactional",
  "accepted": 2,
  "replayed": false,
  "status_url": "http://localhost:8080/api/v1/batches/9b1c..."
}
```

Replaying the **same** request with the same `Idempotency-Key` returns
`200 OK` with `"replayed": true` and dispatches nothing new.

**2. Watch statuses progress** (the worker sends, then the simulated receipt
confirms delivery a few seconds later):

```bash
curl http://localhost:8080/api/v1/subscribers/sub_1001/notifications
```

```json
{
  "data": [
    {
      "subscriber_id": "sub_1001",
      "channel": "sms",
      "status": "delivered",
      "attempts": 1,
      "history": [
        { "status": "queued",    "at": "..." },
        { "status": "sent",      "at": "..." },
        { "status": "delivered", "at": "..." }
      ]
    }
  ],
  "links": { "...": "..." },
  "meta":  { "...": "..." }
}
```

**3. See the different terminal statuses.** Recipient ids drive the mock
directory, so you can demo rejections deterministically:

- `unknown_*` / `missing_*` → no contact on file → **rejected** (unknown subscriber)
- `invalid_*` → malformed address → **rejected** by the gateway
- anything else → a valid derived address → **delivered**

```bash
curl -X POST http://localhost:8080/api/v1/notifications \
  -H "Content-Type: application/json" \
  -d '{"channel":"sms","message":"demo","recipient_ids":["sub_9","unknown_9","invalid_9"]}'
```

**4. Batch summary:**

```bash
curl http://localhost:8080/api/v1/batches/<batch_id>
```

---

## Running the tests

Integration + unit tests run inside the `app` container against the dedicated
`notifications_test` database:

```bash
docker compose exec app php artisan test
```

The suite covers the whole chain end to end:

- `DeliveryChainTest` — request → queue → worker → **provider gateway call** →
  **status change in the DB** (delivered / rejected / undeliverable receipt).
- `SendNotificationJobTest` — transient retries until rejection; redelivery of an
  already-sent message is a no-op (exactly-once).
- `IdempotencyTest` — duplicate request with the same key creates nothing new.
- `PriorityRoutingTest` — transactional vs marketing land on the right queue.
- `DeliveryReceiptTest` — DLR webhook, including duplicate / unknown receipts.
- `SubscriberNotificationsTest` — history + status filtering.
- `BroadcastNotificationTest` — validation + persistence.

> In tests the queue runs synchronously and the mock gateway is pinned to
> deterministic outcomes (see `phpunit.xml`), so the pipeline executes inside the
> request and the resulting database state is asserted directly.

---

## Configuration

All knobs live in `config/notifications.php` and are overridable via environment
(see [`.env.example`](.env.example)). Highlights:

| Variable | Default | Purpose |
|---|---|---|
| `NOTIFICATION_MAX_ATTEMPTS` | `3` | Max send attempts before `rejected`. |
| `NOTIFICATION_RETRY_BACKOFF` | `5,15,30` | Back-off (seconds) between retries. |
| `IDEMPOTENCY_TTL` | `86400` | How long an Idempotency-Key is remembered. |
| `GATEWAY_TRANSIENT_FAILURE_RATE` | `0.15` | Chance a send fails transiently (→ retry). |
| `GATEWAY_PERMANENT_FAILURE_RATE` | `0.05` | Chance a send is permanently rejected. |
| `GATEWAY_DELIVERY_SUCCESS_RATE` | `0.9` | Chance the async receipt confirms delivery. |
| `GATEWAY_SMS_RATE_LIMIT` / `_EMAIL_` | `50` / `100` | Per-second send cap (Redis). |

Tune the failure rates to see retries and rejections more often.

---

## Project layout

```
app/
  Enums/            Channel, Priority, NotificationStatus (+ lifecycle guard)
  Gateways/         NotificationGateway interface + mock SMS/Email providers
  Http/             Controllers, FormRequests, API Resources
  Jobs/             SendNotification (worker), SimulateProviderCallback (DLR)
  Models/           Batch, Notification, NotificationEvent
  Services/         NotificationDispatcher, IdempotencyStore,
                    DeliveryReceiptService, SubscriberDirectory
config/notifications.php   Domain configuration
database/migrations/       batches, notifications, notification_events, failed_jobs
docker/                    nginx + postgres init
tests/Feature, tests/Unit  Integration + unit tests
public/openapi.yaml        API spec (served at /docs)
```

---

## Submitting / pushing to GitHub

This directory is a self-contained git repo. To publish:

```bash
git remote add origin <your-public-repo-url>
git push -u origin main
```

Then share the repo link. The reviewer only needs Docker:
`docker compose up --build`.
