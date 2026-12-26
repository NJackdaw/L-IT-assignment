# Order Processing API (Symfony 8.2 + PostgreSQL 16)

REST API for a simple order processing system, built with **Symfony 8.2**, **PHP 8.4**, **Doctrine ORM**, **PostgreSQL 16**, and **Docker**.

## Features

- `POST /api/orders` — creates an order atomically, reuses or creates the customer by email, calculates the total using integer minor units (`Money`), and dispatches extensible notification handlers.
- `GET /api/orders/{id}` *(Bonus)* — returns full order details with customer and items.
- **Interactive Dashboard (`/`)** — lightweight Twig UI to inspect orders, notification logs, and test `POST /api/orders` / `GET /api/orders/{id}` in the browser.
- **OpenAPI / Swagger UI (`/api/doc`)** — interactive API documentation via `nelmio/api-doc-bundle`.
- **Unit & Functional Tests** — PHPUnit test suite + PHPStan (Level 8) + GitHub Actions CI.

---

## Installation Instructions

### Prerequisites
- [Docker](https://docs.docker.com/get-docker/) and Docker Compose v2

### Setup
1. Clone the repository:
   ```bash
   git clone https://github.com/NJackdaw/L-IT-assignment.git
   cd L-IT-assignment
   ```
2. Build and start the containers:
   ```bash
   docker compose up -d --build
   ```
   *(Or using Make: `make up`)*

---

## How to Start the Application

Once `docker compose up -d --build` finishes, the `app` container entrypoint automatically:
1. Waits for PostgreSQL 16 to become healthy.
2. Runs Doctrine migrations (`doctrine:migrations:migrate`).
3. Starts PHP-FPM behind Nginx.

Available URLs:
- **Interactive Dashboard:** http://localhost:8080/
- **Swagger UI:** http://localhost:8080/api/doc
- **API Base URL:** http://localhost:8080/api

To stop the application:
```bash
docker compose down
```

---

## How to Load Fixtures

Load sample customers, orders, and notification logs into PostgreSQL:
```bash
docker compose exec app php bin/console doctrine:fixtures:load --no-interaction
```
*(Or `make fixtures`)*

---

## Example API Requests

### 1. Create Order (`POST /api/orders`)
```bash
curl -X POST http://localhost:8080/api/orders \
  -H "Content-Type: application/json" \
  -d '{
    "customer": {
      "email": "john@example.com",
      "name": "John Doe"
    },
    "items": [
      {
        "productCode": "BOOK-001",
        "quantity": 2,
        "price": 15.50
      },
      {
        "productCode": "PEN-001",
        "quantity": 3,
        "price": 5.00
      }
    ]
  }'
```

**Response (`201 Created`):**
```json
{
  "id": 1,
  "total": 46,
  "status": "created"
}
```

### 2. Get Order Details (`GET /api/orders/{id}`)
```bash
curl http://localhost:8080/api/orders/1
```

**Response (`200 OK`):**
```json
{
  "id": 1,
  "total": 46,
  "status": "created",
  "createdAt": "2026-12-26T00:00:00+00:00",
  "customer": {
    "id": 1,
    "email": "john@example.com",
    "name": "John Doe"
  },
  "items": [
    {
      "productCode": "BOOK-001",
      "quantity": 2,
      "price": 15.5,
      "subtotal": 31
    },
    {
      "productCode": "PEN-001",
      "quantity": 3,
      "price": 5,
      "subtotal": 15
    }
  ]
}
```

---

## Running Tests & Static Analysis

```bash
# Run PHPUnit tests
docker compose exec app php bin/console doctrine:database:create --env=test --if-not-exists
docker compose exec app php bin/console doctrine:migrations:migrate --no-interaction --env=test
docker compose exec app vendor/bin/phpunit

# Run PHPStan (Level 8)
docker compose exec app vendor/bin/phpstan analyse
```

---

## Assumptions & Design Decisions

1. **Clean Architecture & Separation of Concerns:**
   - `Domain/` holds Entities, Value Objects (`Money`), Enums (`OrderStatus`), and repository/notification interfaces.
   - `Application/` holds validated Request/Response DTOs, `OrderNotifier`, and Use Cases (`CreateOrderHandler`, `GetOrderHandler`).
   - `Infrastructure/` holds Doctrine implementations, concrete notification handlers, HTTP controllers, and `ApiExceptionListener`.
2. **Monetary Values (`Money` Value Object):**
   - Prices and totals are stored in PostgreSQL as `BIGINT` minor units (cents) and calculated with integer arithmetic inside `App\Domain\ValueObject\Money` to prevent floating-point rounding errors.
3. **Transaction Atomicity:**
   - Customer lookup/creation, order creation, and order item persistence execute inside `DoctrineTransactionManager::transactional()` (`EntityManagerInterface::wrapInTransaction()`). If any step fails, nothing is persisted.
   - Notification handlers are triggered *after* the database transaction commits so external/mocked side effects never fire for rolled-back orders.
4. **Extensible Notification Mechanism (Open/Closed Principle):**
   - `OrderNotificationHandlerInterface` is tagged via `#[AutoconfigureTag('app.order_notification_handler')]`.
   - `OrderNotifier` receives all handlers via `#[AutowireIterator('app.order_notification_handler')]`.
   - Adding a new channel (e.g., Slack or SMS) requires only creating a new class implementing `OrderNotificationHandlerInterface` — zero changes to `CreateOrderHandler` or `OrderNotifier`.
   - Included handlers: `EmailOrderNotificationHandler`, `WebhookOrderNotificationHandler`, and `HighValueOrderAlertHandler` (demonstrates conditional `supports()` for orders >= 100.00).
5. **Email Normalization:**
   - Customer emails are normalized (`strtolower(trim($email))`) to ensure case-insensitive uniqueness when matching existing customers.
