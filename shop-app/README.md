# Shop App — Core Application (Laravel 12)

Polyglot e-commerce system. This repository is the **Laravel core application**; stock lives in a
separate **Spring Boot inventory service** that Laravel talks to over **gRPC**
(`proto/inventory.proto` is the shared contract).

```
 Client ──HTTP/JSON──> Laravel (shop_db) ──gRPC──> Spring Boot (inventory_db)
                           │
                           └──> RabbitMQ ──> queue worker ──> e-mail
```

## Architecture

Modular monolith, N-Tier inside every module:

`Route -> Middleware -> Thin Controller -> Service -> Repository -> Eloquent`

```
app/
├── Http/Controllers/Controller.php      (framework base class)
├── Shared/                              cross-cutting kernel (no business rules)
│   ├── Exceptions/                      ApiException(+subclasses), ProblemDetailsRenderer  (RFC 9457)
│   ├── Http/Responses/                  ApiResponse trait (success envelope), ProblemDetails
│   ├── Http/Concerns/ResolvesPerPage.php
│   ├── Inventory/                       Adapter/Gateway for the inventory service
│   │   ├── Contracts/InventoryClientInterface.php      <- what business code depends on
│   │   ├── Adapters/InventoryClientAdapter.php         <- gRPC <-> domain translation
│   │   ├── Adapters/InMemoryInventoryClient.php        <- INVENTORY_DRIVER=fake (dev/tests)
│   │   ├── Grpc/InventoryServiceClient.php             <- client stub
│   │   ├── Grpc/Generated/                             <- protoc output (do not edit)
│   │   ├── DTOs/ Exceptions/
│   ├── Support/Money.php
│   └── Providers/SharedServiceProvider.php             <- binds the interface to an implementation
└── Modules/
    ├── Users/          auth + JWT + RBAC + login rate limit (middleware live here)
    ├── Products/       catalogue (+ public ProductLookupInterface contract)
    ├── Orders/         order saga, state machine, OrderPlacedEvent
    └── Notifications/  listener -> RabbitMQ job -> mail, delivery log
        (each module: Enums, Models, DTOs, Repositories, Services, Http/{Controllers,Requests,Resources,Middleware},
         Database/{Migrations,Seeders}, Routes/api.php, Providers/<Module>ServiceProvider.php)
```

Rules enforced by the structure:
* Controllers only validate (FormRequest), call **one** service method and shape the response.
* Modules talk to each other through **contracts/events/DTOs**, never through each other's repositories.
* Business code never sees gRPC: it depends on `InventoryClientInterface` (Dependency Inversion).

## Place-order flow (`POST /api/v1/orders`)

1. `jwt.auth` -> `role:customer` -> `PlaceOrderRequest` validation.
2. `OrderService` loads active products (prices come from the DB, never from the client).
3. **`ReserveQuantity`** (gRPC). Failures:
   * out of stock -> `409 insufficient-stock` with `remaining_quantity` read from gRPC trailing metadata;
   * deadline exceeded -> best-effort `ReleaseQuantity`, then `504 inventory-timeout`;
   * channel error -> `503 inventory-unavailable`.
4. `DB::transaction` saves order + items inside `try/catch`.
   **On any failure the catch block sends the compensating `ReleaseQuantity`**, then returns `500 order-creation-failed`.
5. After commit only: **`ConfirmQuantity`** (if it fails, a queued job retries; the order is never rolled back).
6. `OrderPlacedEvent` -> `QueueOrderPlacedNotification` listener -> `SendOrderPlacedNotificationJob` on RabbitMQ.
7. **`202 Accepted`** is returned immediately.

## Endpoints (`/api/v1`)

| Method | Path | Access |
|---|---|---|
| POST | `/auth/register` | public (always creates a *customer*) |
| POST | `/auth/login` | public, rate limited: 5 failures -> blocked 60 s (`429` + `Retry-After`) |
| GET | `/auth/me`, POST `/auth/logout` | any authenticated user |
| GET | `/products`, `/products/{id}`, `/products/{id}/availability?quantity=N` | public (availability = gRPC `CheckQuantity`) |
| POST / PATCH / DELETE | `/products`, `/products/{id}` | admin |
| POST | `/orders` | customer -> `202` |
| GET | `/orders`, `/orders/{id}` | customer: own orders only (`403` otherwise); admin: all |
| PATCH | `/orders/{id}/status` | admin (state machine; `cancelled` also releases stock) |
| GET | `/notifications` | own delivery log |

Errors are `application/problem+json` (RFC 9457): `type`, `title`, `status`, `detail`, `instance` + extensions
(`errors`, `remaining_quantity`, `retry_after_seconds`, ...). Successes use
`{ "status": "success", "message": "...", "data": ..., "meta": ... }`.

## Setup

Requirements: PHP >= 8.2 with **ext-grpc**, Composer, MySQL, RabbitMQ.

```bash
composer install
php -r "echo bin2hex(random_bytes(32));"     # put the output in JWT_SECRET (.env already has one for dev)
mysql -e "CREATE DATABASE shop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
php artisan migrate --seed                    # admin@shop.test / Admin@12345, customer@shop.test / Customer@12345 (DEV ONLY)
php artisan serve
php artisan queue:work rabbitmq --queue=notifications,inventory,default --tries=3
```

No Spring Boot yet? Set `INVENTORY_DRIVER=fake` in `.env` — an in-memory inventory (100 units per product) is used.

Tests (no gRPC/RabbitMQ needed; SQLite in memory, fake inventory, `Queue::fake()`):

```bash
php artisan test
```

## Inventory service contract (for the Spring Boot phase)

* gRPC port **9090** (`INVENTORY_GRPC_HOST`); Tomcat/HTTP stays on 8080.
* RPCs: `CheckQuantity`, `ReserveQuantity`, `ConfirmQuantity`, `ReleaseQuantity` (see `proto/inventory.proto`).
* `ReserveQuantity` is idempotent per `reservation_id`; creates a `PENDING` reservation.
* Out of stock -> status `RESOURCE_EXHAUSTED` + trailing metadata `product-id` and `remaining-quantity`.
* `ReleaseQuantity` is idempotent and valid for `PENDING` **and** `CONFIRMED` reservations (cancelled orders use it).
* A scheduled job must expire `PENDING` reservations older than 5 minutes and return the stock.
* Product ids seeded by `ProductSeeder` are 1..5 and must exist in `inventory_db`.
* Regenerate PHP stubs after editing the proto: `composer proto` (needs `protoc`).
