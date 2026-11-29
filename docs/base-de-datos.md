# Base de datos

Modelo de datos de la plataforma de alquiler de vehículos con sucursales y flota de empresa.

## Diagrama entidad-relación

```mermaid
erDiagram
    STATES     ||--o{ CITIES       : "tiene"
    CITIES     ||--o{ BRANCHES     : "aloja"
    BRANCHES   ||--o{ CARS         : "dispone de"
    BRANCHES   |o--o{ USERS        : "emplea"
    MAKERS     ||--o{ MODELS       : "fabrica"
    MAKERS     ||--o{ CARS         : ""
    MODELS     ||--o{ CARS         : ""
    CAR_TYPES  ||--o{ CARS         : ""
    FUEL_TYPES ||--o{ CARS         : ""
    CARS       ||--o{ CAR_IMAGES   : "tiene"
    CARS       ||--o{ CAR_FEATURE  : ""
    FEATURES   ||--o{ CAR_FEATURE  : ""
    CARS       ||--o{ FAVOURITE_CARS : ""
    USERS      ||--o{ FAVOURITE_CARS : ""
    CARS       ||--o{ RENTALS      : "se alquila en"
    USERS      ||--o{ RENTALS      : "reserva (customer)"
    USERS      |o--o{ RENTALS      : "gestiona (managed_by)"
    BRANCHES   |o--o{ RENTALS      : "recogida / devolución"
    INSURANCES |o--o{ RENTALS      : "cubre"
    RENTALS    ||--o{ RENTAL_EXTRA : ""
    EXTRAS     ||--o{ RENTAL_EXTRA : ""
    RENTALS    ||--o| INVOICES     : "se factura en"
    CARS       ||--o{ WORK_ORDERS  : "se repara en"
    USERS      ||--o{ WORK_ORDERS  : "reporta / se asigna"

    USERS {
        bigint id PK
        string email UK
        string phone UK
        string rol "user | admin | gerente_sucursal | agente_entrega | mecanico_taller"
        bigint branch_id FK "solo personal de sucursal"
    }
    BRANCHES {
        bigint id PK
        string code UK
        bigint city_id FK
        time opens_at
        time closes_at
        bool is_active
    }
    CARS {
        bigint id PK
        bigint branch_id FK
        bigint maker_id FK
        bigint model_id FK
        bigint car_type_id FK
        bigint fuel_type_id FK
        string vin
        string plate UK
        int mileage "CHECK >= 0"
        decimal daily_rate "CHECK > 0"
        decimal deposit "CHECK >= 0"
        timestamp published_at
        timestamp deleted_at "soft delete"
    }
    FEATURES {
        bigint id PK
        string slug UK
        string category
    }
    CAR_FEATURE {
        bigint car_id PK,FK
        bigint feature_id PK,FK
    }
    FAVOURITE_CARS {
        bigint id PK
        bigint car_id FK
        bigint user_id FK
        string notes
        timestamp added_at
    }
    RENTALS {
        bigint id PK
        bigint car_id FK
        bigint customer_id FK
        bigint managed_by_id FK
        bigint pickup_branch_id FK
        bigint return_branch_id FK
        bigint insurance_id FK
        date start_date "CHECK end_date >= start_date"
        date end_date
        smallint days "CHECK >= 1"
        decimal daily_rate "precio congelado"
        decimal total_price
        string status
        string payment_status
        string deposit_status
        string contract_number UK
    }
    EXTRAS {
        bigint id PK
        string code UK
        string pricing_type "per_day | per_rental"
        decimal price
        tinyint max_quantity
    }
    RENTAL_EXTRA {
        bigint id PK
        bigint rental_id FK
        bigint extra_id FK
        tinyint quantity "CHECK >= 1"
        string pricing_type "congelado"
        decimal unit_price "congelado"
        decimal subtotal
    }
    INSURANCES {
        bigint id PK
        string code UK
        decimal daily_price
        decimal deductible
    }
    INVOICES {
        bigint id PK
        bigint rental_id FK,UK
        string number UK
        date issued_at
        decimal base_amount
        decimal tax_rate
        decimal tax_amount
        decimal total
    }
    WORK_ORDERS {
        bigint id PK
        bigint car_id FK
        bigint reported_by_id FK
        bigint assigned_to_id FK
        string type
        string status
        date start_date
        date end_date
        decimal cost
    }
```

Los catálogos (`makers`, `models`, `car_types`, `fuel_types`, `states`, `cities`) solo tienen `id` y `name` (más la FK a su padre), por eso no se detallan.

## Justificación de las entidades

| Entidad | Por qué existe |
|---------|----------------|
| **users** | Una sola tabla para clientes y personal; el campo `rol` decide permisos. El personal de sucursal (gerente, agente, mecánico) tiene `branch_id`; clientes y admin no. Evita duplicar autenticación en varias tablas. |
| **branches** | La empresa opera en varias sucursales: cada coche pertenece a una, el personal trabaja en una y las reservas tienen sucursal de recogida y devolución (pueden ser distintas). |
| **cars** | La flota de la empresa. Guarda solo datos del vehículo y su tarifa vigente; la ubicación se obtiene a través de la sucursal (`Car → Branch → City`), así no hay direcciones duplicadas. `plate` es única y se usa *soft delete* para no perder el histórico de reservas. |
| **makers / models / car_types / fuel_types** | Catálogos normalizados: evitan texto libre repetido ("Toyota", "toyota") y permiten filtrar por FK con índice. |
| **states / cities** | Geografía normalizada para ubicar sucursales y filtrar por provincia (`State hasManyThrough Car`). |
| **features + car_feature** | Equipamiento (GPS, Bluetooth…) como catálogo n:m. Sustituye a la antigua tabla `car_features` con una columna booleana por característica, que obligaba a migrar cada vez que se añadía una. |
| **car_images** | Varias fotos por coche, ordenadas por `position`. |
| **favourite_cars** | Pivote n:m usuario↔coche con datos propios (`notes`, `added_at`). |
| **rentals** | El núcleo del negocio. Congela los precios aplicados (`daily_rate`, `insurance_daily_rate`, importes) para que un cambio posterior de tarifa no altere reservas ya hechas. Guarda estados de reserva, pago y fianza, firmas y kilometraje de entrega/devolución. |
| **extras + rental_extra** | Extras contratables (silla infantil, conductor adicional…). La pivote guarda `quantity`, `pricing_type`, `unit_price` y `subtotal` congelados en el momento de la contratación. |
| **insurances** | Coberturas con precio diario y franquicia; una reserva tiene como máximo una. |
| **invoices** | Factura 1:1 con la reserva (`rental_id` único), con base, IVA y total. Separada de `rentals` porque tiene numeración legal propia y no debe modificarse tras emitirse. |
| **work_orders** | Mantenimiento y averías de cada coche, con quién lo reporta, el mecánico asignado, el periodo (`start_date`–`end_date`) y el coste. Separado de `rentals` porque tiene su propio ciclo de estados y personal. |

## Relaciones

| Tipo | Ejemplos |
|------|----------|
| 1:1 | `Rental hasOne Invoice` |
| 1:n | `Branch hasMany Car`, `Maker hasMany CarModel`, `Car hasMany CarImages`, `User hasMany Rental`, `Car hasMany WorkOrder` |
| n:m simple | `Car belongsToMany Feature` (`car_feature`) |
| n:m con columnas en la pivote | `User belongsToMany Car` (`favourite_cars`: `notes`, `added_at`) y `Rental belongsToMany Extra` (`rental_extra`, modelo pivote `RentalExtra`) |
| A través de otra tabla | `Car hasOneThrough City` (vía Branch), `State hasManyThrough Car` |

La pivote `rental_extra` se maneja desde el código con `Rental::addExtra()`, que calcula el subtotal según `pricing_type` y lo guarda con `syncWithoutDetaching`, y con `Rental::applyInsurance()` para el seguro. Ambos recalculan el total de la reserva.

## Integridad

- **Claves foráneas** con la acción de borrado elegida según el caso: `restrict` donde hay que conservar histórico (coche → reservas, reserva → factura), `cascade` en pivotes y `nullOnDelete` en referencias opcionales (gestor, seguro).
- **Únicas**: `users.email`, `cars.plate`, `branches.code`, `rentals.contract_number`, `invoices.number`, `invoices.rental_id`, `(rental_id, extra_id)` en `rental_extra`.
- **CHECK** (MySQL/MariaDB/PostgreSQL): fechas no invertidas, importes y cantidades no negativos, kilometraje de devolución ≥ entrega. Ver `2026_11_29_000002_add_check_constraints.php`.
- **Índices** para las consultas frecuentes: disponibilidad `(car_id, status, start_date, end_date)` en reservas, `(car_id, start_date, end_date)` en órdenes de trabajo, `(branch_id, car_type_id)`, `daily_rate` y `published_at` en coches, `(car_id, position)` en imágenes.

## Datos de prueba

`DatabaseSeeder` fija la semilla de Faker (`SEED = 2026`), así que dos ejecuciones generan los mismos coches, precios, extras y facturas. Las fechas de las reservas se calculan respecto al día actual para que siempre haya reservas pasadas, en curso y futuras. Cada modelo tiene su factory.

Tests relacionados: `tests/Feature/DatabaseIntegrityTest.php` (restricciones y reproducibilidad del seeder), `CatalogModelsTest.php`, `CarModelTest.php`, `RentalTest.php` y `RentalPricingTest.php` (relaciones y pivote con columnas).
