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
    class ValidationException {
        <<Exception>>
    }

    class ProductRepository {
        <<Repository>>
        +search(filters) array
        +find(id) array
        +findBySku(sku) array
        +create(sku, name, price, categoryId, supplierId) int
        +update(id, sku, name, price, categoryId, supplierId)
        +delete(id)
    }
    class StockMovementRepository {
        <<Repository>>
        +record(productId, type, quantity, reason) bool
        +forProduct(productId) array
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

    ProductController --> ProductService
    ProductController --> CategoryService
    ProductController --> SupplierService
    CategoryController --> CategoryService
    SupplierController --> SupplierService
    StockController --> StockService

    ProductService --> ProductRepository
    ProductService --> CategoryRepository
    ProductService --> SupplierRepository
    ProductService --> StockService
    StockService --> ProductRepository
    StockService --> StockMovementRepository
    CategoryService --> CategoryRepository
    SupplierService --> SupplierRepository

    ProductService ..> ValidationException : кидає
    StockService ..> ValidationException : кидає
    CategoryService ..> ValidationException : кидає
    SupplierService ..> ValidationException : кидає

    ProductRepository --> PDO
    StockMovementRepository --> PDO
    CategoryRepository --> PDO
    SupplierRepository --> PDO
    Database ..> PDO : створює
