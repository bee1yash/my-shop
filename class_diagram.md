```mermaid
classDiagram
    direction TB

    class Controller {
        <<abstract>>
        #render(view, data)
        #redirect(url)
    }
    class ProductController {
        <<Controller>>
        +index()
        +search()
        +edit()
        +delete()
    }
    class CategoryController {
        <<Controller>>
        +index()
        +delete()
    }
    class SupplierController {
        <<Controller>>
        +index()
        +delete()
    }
    class StockController {
        <<Controller>>
        +show()
    }
    class ReportController {
        <<Controller>>
        +summary()
        +forecast()
    }

    class ProductService {
        <<Service>>
        +normalizeFilters(input) array
        +list(filters) array
        +get(id) array
        +create(input) int
        +update(id, input)
        +delete(id)
        -validate(input) array
    }
    class StockService {
        <<Service>>
        +getProduct(id) array
        +stockIn(productId, quantity, reason)
        +stockOut(productId, quantity, reason)
        +history(productId) array
        -register(productId, type, quantity, reason)
    }
    class CategoryService {
        <<Service>>
        +list() array
        +create(name) int
        +delete(id)
    }
    class SupplierService {
        <<Service>>
        +list() array
        +create(name, contact) int
        +delete(id)
    }
    class ReportService {
        <<Service>>
        +summary() array
    }
    class ForecastService {
        <<Service>>
        +recommend(periodDays, coverageDays, onlyNeeded, referenceTimestamp) array
        +summarize(rows) array
        -buildRow(product, totalSold, periodDays, coverageDays) array
        -resolveStatus(quantity, isLowStock, daysUntilStockout, recommendedOrder) string
    }
    class ValidationException {
        <<Exception>>
    }

    class ProductRepository {
        <<Repository>>
        +search(filters) array
        +find(id) array
        +findBySku(sku) array
        +create(sku, name, price, categoryId, supplierId, reorderLevel) int
        +update(id, sku, name, price, categoryId, supplierId, reorderLevel)
        +delete(id)
    }
    class StockMovementRepository {
        <<Repository>>
        +record(productId, type, quantity, reason, createdAt) bool
        +forProduct(productId) array
        +outgoingTotalsSince(sinceUtc) array
    }
    class CategoryRepository {
        <<Repository>>
        +all() array
        +find(id) array
        +findByName(name) array
        +create(name) int
        +delete(id)
    }
    class SupplierRepository {
        <<Repository>>
        +all() array
        +find(id) array
        +create(name, contact) int
        +delete(id)
    }
    class ReportRepository {
        <<Repository>>
        +inventorySummary() array
        +categoryBreakdown() array
        +lowStockProducts() array
        +productsWithMeta() array
    }
    class Database {
        +connection() PDO$
        +open(path) PDO$
    }
    class PDO {
        <<PHP>>
    }

    Controller <|-- ProductController
    Controller <|-- CategoryController
    Controller <|-- SupplierController
    Controller <|-- StockController
    Controller <|-- ReportController

    ProductController --> ProductService
    ProductController --> CategoryService
    ProductController --> SupplierService
    CategoryController --> CategoryService
    SupplierController --> SupplierService
    StockController --> StockService
    ReportController --> ReportService
    ReportController --> ForecastService

    ProductService --> ProductRepository
    ProductService --> CategoryRepository
    ProductService --> SupplierRepository
    ProductService --> StockService
    StockService --> ProductRepository
    StockService --> StockMovementRepository
    CategoryService --> CategoryRepository
    SupplierService --> SupplierRepository
    ReportService --> ReportRepository
    ForecastService --> ReportRepository
    ForecastService --> StockMovementRepository

    ProductService ..> ValidationException : кидає
    StockService ..> ValidationException : кидає
    CategoryService ..> ValidationException : кидає
    SupplierService ..> ValidationException : кидає
    ForecastService ..> ValidationException : кидає

    ProductRepository --> PDO
    StockMovementRepository --> PDO
    CategoryRepository --> PDO
    SupplierRepository --> PDO
    ReportRepository --> PDO
    Database ..> PDO : створює
```
