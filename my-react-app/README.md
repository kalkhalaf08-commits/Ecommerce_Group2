# Shop Admin Console (React)

Admin web app for the Shop platform. It is also a **test console**: besides the admin functions it can check that
Laravel and the Spring Boot inventory service really talk to each other.

> Customers will use a separate **Flutter mobile app** later; this web app is for administrators only
> (customer accounts are refused at login).

## Run

Requirements: **Node 20.19+ or 22.12+**, Laravel on `:8000`, Spring Boot on `:8080` (see their READMEs).

```bash
npm install
npm run dev          # http://localhost:5173
```

Sign in with the seeded admin: `admin@shop.test` / `Admin@12345` (pre-filled in dev mode).

No CORS setup is needed in development: the Vite dev server proxies
`/laravel/*` → `http://127.0.0.1:8000` and `/spring/*` → `http://127.0.0.1:8080` (see `vite.config.js`).
It uses `127.0.0.1` on purpose: on Windows `localhost` can resolve to IPv6 and be refused by XAMPP/Spring.
Different ports? Copy `.env.example` to `.env` and set `VITE_LARAVEL_TARGET` / `VITE_SPRING_TARGET`.

## Customer shop (test portal for the mobile app)

Open **http://localhost:5173/shop** (use a *different browser* than the admin, or the same one: the two sessions
are stored separately). It follows the same API contract as the mobile Postman collection and **does not need any
Laravel change**.

| Page | Route | Needs login |
|---|---|---|
| Products (search, pagination) | `/shop` | no |
| Product detail + *Check availability* (Laravel → gRPC → Spring) | `/shop/products/:id` | no |
| Cart (kept in the browser) and checkout | `/shop/cart` | to place the order |
| Sign in / Register | `/shop/login`, `/shop/register` | no |
| My orders and order detail (status progress) | `/shop/orders`, `/shop/orders/:id` | yes |
| Notifications | `/shop/notifications` | yes |

What it demonstrates: placing an order (202), the out-of-stock case (409 with the remaining quantity and a
"Set quantity to N" shortcut), other customers' orders being refused (403), and admin accounts being refused at the
shop login. Test account: `customer@shop.test` / `Customer@12345` (pre-filled in dev mode) or register a new one.

Handy two-browser test: place an order in the shop, then confirm/ship/cancel it from the admin console and refresh
*My orders*.

## Running with Docker (Laravel + Spring in containers)

Easiest: keep Laravel and Spring in Docker with their ports published (8000 and 8080) and run this app on the host
(`npm install && npm run dev`). The proxy already points to `127.0.0.1:8000` and `127.0.0.1:8080`.

To run it in a container too, add a service to your compose file (adjust the service names/ports to yours):

```yaml
  admin-web:
    image: node:22-alpine
    working_dir: /app
    volumes:
      - ./my-react-app:/app
      - admin_node_modules:/app/node_modules
    ports: ["5173:5173"]
    environment:
      VITE_LARAVEL_TARGET: http://laravel:8000   # service name + the port Laravel listens on INSIDE the network
      VITE_SPRING_TARGET: http://spring:8080
      VITE_USE_POLLING: "true"
    command: sh -c "npm install && npm run dev -- --host 0.0.0.0"
    depends_on: [laravel, spring]
volumes:
  admin_node_modules:
```

Open http://localhost:5173 in your browser (the browser only talks to Vite; Vite talks to the containers).

## What it does

| Page | Admin functions |
|---|---|
| **Dashboard** | order counts per status, pending orders, recent orders, low-stock alerts, products without stock |
| **Products** | list **including inactive** products, search/filter, create (with initial stock), edit, activate/deactivate, delete, set stock |
| **Orders** | all customers' orders, filter by status, order detail with customer + items + live stock |
| **Order detail** | status workflow (only transitions Laravel allows); *Cancel* returns the stock to the inventory service |
| **Inventory** | live stock from Spring, search, "only low/out/not stocked", set quantity per product |
| **Diagnostics** | connectivity checks (Laravel, Spring, DB, JWT, Laravel→Spring gRPC) and an **integration lab** that places a test order, verifies Spring's stock moved, cancels it and verifies the stock came back |

The top bar shows two live indicators (Laravel / Spring) refreshed every 20 s.

## Backend endpoints used

Laravel: `POST /api/v1/auth/login`, `GET /auth/me`, `POST /auth/logout`, `GET /api/v1/admin/products` (new, includes
inactive), `POST|PATCH|DELETE /api/v1/products`, `GET /api/v1/products/{id}/availability`, `GET /api/v1/orders`,
`GET /api/v1/orders/{id}`, `PATCH /api/v1/orders/{id}/status`.
Spring: `GET /health`, `GET /api/stock`, `PUT /api/stock/{productId}` (new).

## Tests

```bash
npm test      # 38 UI scenarios (admin + customer shop) run in jsdom against an in-memory fake of both backends
npm run lint
npm run build
```

## Before going to production

* `PUT /api/stock/{id}` on Spring has **no authentication** (dev/test tool). Protect it, or expose stock changes
  through Laravel (e.g. a new gRPC RPC) instead of calling Spring from the browser.
* A build served from another origin needs `VITE_API_URL` / `VITE_SPRING_URL` and CORS on both backends.
* The JWT is kept in `localStorage`, which is fine for an internal console; use httpOnly cookies for anything public.

## Structure

```
src/api/         fetch wrapper (token, RFC 9457 errors), laravel/spring clients
src/context/     AuthProvider, ToastProvider
src/hooks/       useAsync, useAuth, useToast, useDebouncedValue
src/components/  Layout, Modal, ConfirmDialog, ErrorBanner, Pagination, badges, health dots
src/pages/       Login, Dashboard, Products, Orders, OrderDetail, Inventory, Diagnostics
src/test/        fake backend + scenario tests
```
