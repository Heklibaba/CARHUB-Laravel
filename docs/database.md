# CARHUB adatmodell és 3NF

A 13 üzleti táblát a Laravel-migrációk hozzák létre. A munkamenethez, gyorsítótárhoz és háttérfeladatokhoz tartozó Laravel-táblák külön infrastruktúra-adatokat tárolnak.

```mermaid
erDiagram
    USERS ||--o{ GARAGE_CARS : tulajdonos
    BRANDS ||--o{ CAR_MODELS : marka
    CAR_MODELS ||--o{ CARS : modell
    CARS o|--o{ GARAGE_CARS : katalogusalap
    TUNING_CATEGORIES ||--o{ TUNING_PARTS : kategoria
    CARS ||--o{ PART_COMPATIBILITIES : illik
    TUNING_PARTS ||--o{ PART_COMPATIBILITIES : alkatresz
    GARAGE_CARS ||--o{ GARAGE_CAR_TUNING_PARTS : build
    TUNING_PARTS ||--o{ GARAGE_CAR_TUNING_PARTS : alkatresz
    GARAGE_CAR_TUNING_PARTS ||--o{ BUILD_STEPS : esemeny
    GARAGE_CARS ||--o{ CONFIGURATIONS : terv
    CONFIGURATIONS ||--o{ CONFIGURATION_PARTS : tervalkatresz
    TUNING_PARTS ||--o{ CONFIGURATION_PARTS : alkatresz
    GARAGE_CARS ||--o{ GARAGE_CAR_IMAGES : foto
```

| Tábla | Kulcs és lényeges funkcionális függés |
|---|---|
| `users` | `id`, alternatív kulcs az egyedi e-mail. A fiókadatai a felhasználóhoz tartoznak. |
| `brands` | `id` és az egyedi név. |
| `car_models` | `id`, alternatív kulcs `(brand_id, name)`. A márkanév a `brands` táblában van. |
| `cars` | `id`, az EPA-ból importált soroknál az egyedi `epa_id` is azonosítja a változatot. A specifikáció az adott változat tulajdonsága. |
| `garage_cars` | `id`. Egy felhasználónak azonos katalógusváltozatból több saját példánya lehet. A saját becenév, szín, óraállás és felülírt adatok példányfüggők. |
| `tuning_categories` | `id` és az egyedi név. |
| `tuning_parts` | `id`, cikkszámos soroknál a gyártó és a cikkszám együtt egyedi. Az alapár és a forráshivatkozás ehhez a termékhez tartozik. |
| `part_compatibilities` | Az `id` mellett a `(car_id, tuning_part_id)` pár egyedi. Az illesztési megjegyzés a teljes párhoz tartozik. |
| `garage_car_tuning_parts` | Az `id` mellett a `(garage_car_id, tuning_part_id)` pár egyedi. A mennyiség és a megjegyzés az adott buildhez tartozik. |
| `configurations` | `id`. A konfiguráció neve, színkódja és leírása egy mentett tervet jellemez. |
| `configuration_parts` | Az `id` mellett a `(configuration_id, tuning_part_id)` pár egyedi. A mennyiség a teljes pártól függ. |
| `build_steps` | `id`. Az időpont, állapot és tényleges kiadás az adott esemény tulajdonsága. Azonos dátumú eseményeket az azonosító rendez. |
| `garage_car_images` | `id`. A tárolási útvonal, képaláírás és sorrend az adott képhez tartozik. A borítókép kijelölését tranzakció védi. |

1. **1NF.** A listák több sorban vannak. Egy konfiguráció alkatrészei a kapcsolótáblában, egy autó képei a képtáblában szerepelnek.
2. **2NF.** Az összetett jelölt kulcsoknál az adat a teljes pártól függ. Egy alkatrész darabszáma például konfigurációnként eltérhet.
3. **3NF.** A márkanév és a kategórianév kapcsolaton keresztül olvasható. A konfigurációs tétel az alkatrész azonosítóját és a mennyiséget tartalmazza. A garázsautó üres felülírása az aktuális katalógusértéket örökli. Saját felülírás esetén a tárolt érték a konkrét példányhoz tartozik. A referenciaár, a kifizetés és a beszerelés költsége külön üzleti tények.

A teljesítmény, a tömeg, a PI és az összesített ár lekérdezéskor számolódik. Az elsődleges és idegen kulcsokat a MySQL/MariaDB ellenőrzi. Az alkatrész illesztését és a tulajdonosi hozzáférést Laravel ellenőrzi.
