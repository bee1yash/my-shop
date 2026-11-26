flowchart LR
    Seller(["Продавець"])
    Keeper(["Працівник складу"])
    Owner(["Власник магазину"])

    subgraph SYS[" "]
        UC1(["Переглянути список товарів"])
        UC2(["Шукати, фільтрувати й сортувати товари"])
        UC3(["Додати / редагувати / видалити товар"])
        UC4(["Керувати категоріями"])
        UC5(["Керувати постачальниками"])
        UC6(["Зареєструвати надходження товару"])
        UC7(["Зареєструвати продаж / списання"])
        UC8(["Переглянути історію операцій товару"])
        UC9(["Перевірити достатність залишку"])
        UC10(["Переглянути товари з низьким залишком"])
        UC11(["Отримати рекомендації щодо поповнення"])
    end

    Seller --- UC1
    Seller --- UC2
    Seller --- UC7
    Seller --- UC8

    Keeper --- UC1
    Keeper --- UC2
    Keeper --- UC6
    Keeper --- UC8

    Owner --- UC1
    Owner --- UC2
    Owner --- UC3
    Owner --- UC4
    Owner --- UC5
    Owner --- UC8
    Owner --- UC10
    Owner --- UC11


    classDef planned stroke-dasharray: 5 5
    class UC10,UC11 planned
