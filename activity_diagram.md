# Діаграма активності (Activity Diagram)

## Алгоритм прогнозування поповнення запасів

```mermaid
flowchart TD
    Start(["Початок: запит сторінки прогнозу"]) --> Validate["Перевірити параметри periodDays та coverageDays (1..365)"]
    Validate -->|Невалідні| Err["Кинути ValidationException і показати помилку"]
    Err --> EndNode(["Кінець"])
    Validate -->|Валідні| Fetch["Завантажити товари та суми списань ('out') за останні periodDays"]
    Fetch --> LoopStart{"Є наступний товар?"}
    LoopStart -->|Ні| Sort["Відсортувати за статусом (critical, warning, ok), обсягом замовлення та днями до вичерпання"]
    Sort --> Render["Підсумувати вартість і відобразити таблицю рекомендацій"]
    Render --> EndNode

    LoopStart -->|Так| CalcVel["dailyVelocity = totalSold / periodDays"]
    CalcVel --> HasSales{"totalSold > 0?"}
    HasSales -->|Так| CalcDays["daysUntilStockout = quantity / dailyVelocity"]
    HasSales -->|Ні| NullDays["daysUntilStockout = null"]
    CalcDays --> CalcTarget["targetStock = max(ceil(dailyVelocity * coverageDays), reorderLevel)"]
    NullDays --> CalcTarget
    CalcTarget --> CalcOrder["recommendedOrder = max(0, targetStock - quantity)"]
    CalcOrder --> CheckOnly{"Фільтр onlyNeeded увімкнено і order == 0 і quantity > reorderLevel?"}
    CheckOnly -->|Так| LoopStart
    CheckOnly -->|Ні| Classify["Визначити статус: critical (0 шт або <= 3 дн.), warning (order > 0 або low stock), ok"]
    Classify --> LoopStart
```
