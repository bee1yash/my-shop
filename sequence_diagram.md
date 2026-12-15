# Діаграми послідовності (Sequence Diagrams)

## 1. Реєстрація продажу / списання товару

```mermaid
sequenceDiagram
    actor Seller as Продавець
    participant SC as StockController
    participant SS as StockService
    participant PR as ProductRepository
    participant SMR as StockMovementRepository
    participant DB as SQLite (PDO)

    Seller->>SC: POST /index.php?action=stock&id=1 (type=out, qty, reason)
    SC->>SS: stockOut(productId, qty, reason)
    SS->>PR: find(productId)
    PR->>DB: SELECT * FROM products WHERE id = :id
    DB-->>PR: рядок товару
    PR-->>SS: product
    alt qty <= 0 або qty > product.quantity
        SS-->>SC: ValidationException
        SC-->>Seller: HTML з повідомленням про помилку
    else залишку достатньо
        SS->>SMR: record(productId, "out", qty, reason)
        SMR->>DB: BEGIN TRANSACTION
        SMR->>DB: UPDATE products SET quantity = quantity - qty WHERE id = :id AND quantity - qty >= 0
        SMR->>DB: INSERT INTO stock_movements (...)
        SMR->>DB: COMMIT
        DB-->>SMR: true
        SMR-->>SS: true
        SS-->>SC: void
        SC-->>Seller: 302 Redirect -> /index.php?action=stock&id=1
    end
```

## 2. Прогноз поповнення запасів

```mermaid
sequenceDiagram
    actor Owner as Власник магазину
    participant RC as ReportController
    participant FS as ForecastService
    participant RR as ReportRepository
    participant SMR as StockMovementRepository
    participant DB as SQLite (PDO)

    Owner->>RC: GET /index.php?action=forecast&period_days=30&coverage_days=14
    RC->>FS: recommend(30, 14, onlyNeeded)
    FS->>RR: productsWithMeta()
    RR->>DB: SELECT p.*, c.name, s.name FROM products ...
    DB-->>RR: список товарів
    RR-->>FS: products
    FS->>SMR: outgoingTotalsSince(sinceUtc)
    SMR->>DB: SELECT product_id, SUM(quantity) FROM stock_movements WHERE type='out' AND created_at >= :since GROUP BY product_id
    DB-->>SMR: суми списань по товарах
    SMR-->>FS: salesByProduct
    FS->>FS: Розрахунок швидкості, прогнозу вичерпання та рекомендованого замовлення
    FS-->>RC: відсортовані рядки рекомендацій
    RC->>FS: summarize(rows)
    FS-->>RC: підсумки закупівлі
    RC-->>Owner: HTML сторінка прогнозу поповнення
```
