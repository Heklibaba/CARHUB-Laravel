# CARHUB – virtuális garázs és tuningműhely

Laravel 12, Blade, Bootstrap, saját CSS, sima JavaScript és MySQL/MariaDB. A Windows Forms adminprogram ugyanazt a katalógust a Laravel REST API-ján kezeli.

## Helyi telepítés

PHP 8.2+, PDO MySQL, Composer és egy MySQL- vagy MariaDB-adatbázis szükséges. A webszerver dokumentumgyökere a public mappa.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
```

Hozz létre egy üres adatbázist, majd az alkalmazás saját adatbázis-fiókjával állítsd be a .env fájlt.

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carhub
DB_USERNAME=carhub
DB_PASSWORD=
```

```powershell
php artisan migrate
php artisan db:seed
php artisan serve --port=8001
```

A főoldal címe http://127.0.0.1:8001. Meglévő rendszeren készíts mentést, majd szintén a migrate és db:seed parancsot futtasd. A seeder az EPA-azonosítókat és a gyártó–cikkszám párokat használja, ezért ismételt futáskor az importált sorok megmaradnak. A saját adataid a meglévő adatbázisban és privát tárhelyen maradnak.

Gyors SQLite-próbához az alapértelmezett .env fájl és egy üres database/database.sqlite fájl is használható. A mintagarázs tesztjei külön, memóriában futnak. A git tároló üres helyi adatbázissal indul.

## Adatok és árak

- 710 autóváltozat, 45 márka, 2000–2026 közötti modellévek. A válogatás az [EPA amerikai járműadatbázisából](https://www.fueleconomy.gov/feg/download.shtml) készült. A JSON EPA-azonosító alapján visszakereshető. Az EPA vegyes amerikai MPG l/100 km-re átszámítva jelenik meg. Elektromos MPGe értéket nem jelenítünk meg üzemanyag-fogyasztásként.
- A 2014-es BMW 435i Coupé automata és kézi kiviteléhez a [BMW gyártói adatlapja](https://www.press.bmwgroup.com/canada/article/attachment/T0143790EN/219811#page=2) adja a tömeget, a nyomatékot és a teljesítményt. A 300 angolszász bHP kerekítve 304 metrikus LE.
- Nyolc valós K&N és Eibach termékhez van gyártói hivatkozás, cikkszámos keresés az Árukeresőn és a Google Shoppingban. Az összehasonlítók az aktuális ajánlatokat jelenítik meg saját oldalukon. Ellenőrzött hazai referenciaár hiányában az ár üres marad.
- A dokumentált illeszkedést az alkatrész–autó kapcsolat és a megjegyzése adja. Az Eibach E10-20-031-02-22 esetén a [gyártói kereső](https://eibach.com/eps-search?make=BMW&model=435i&submodel=Coupe+F32&year=2014) adta a két 2014-es RWD 435i változat alapját. A többi terméknél az adatlap alapján kell az illesztést ellenőrizni.
- A külön DemoCatalogSeeder a teszteléshez használható. Az alapértelmezett telepítés forrásolt adatokat tölt be. A korábban rögzített demórekordok és a rájuk mutató mentések megmaradnak.

## Műhelykereső

A /shops oldalon megadható a település, a Google Térkép hivatkozása minden esetben használható. Opcionális szerveroldali GOOGLE_PLACES_API_KEY beállítással a [Places Text Search](https://developers.google.com/maps/documentation/places/web-service/text-search) legalább 4 csillagos találatait az alkalmazás is listázza. A kulcs csak a szerveren tárolandó. Kérésenként a keresett település megy a Google felé, automatikus helymeghatározás nincs. Kulcs és hálózat nélküli esetben a térképlink megmarad. Az integráció tesztje szimulált választ használ, élő Google-híváshoz saját, engedélyezett kulcs és megfelelő kvóta kell.

## Becslés és Build Tracker

- Edu-v3. A gyári értékhez alkatrészkategóriánként a legnagyobb ismert pozitív lóerő-, illetve nyomatékeltérés adódik hozzá. Az ismert negatív motorhatás alkatrésztípusonként egyszer számít. A darabszám a tömegeltérésre és a költségre hat.
- Ismeretlen gyári adat vagy kiválasztott ismeretlen alkatrészhatás esetén a megfelelő összesítés ismeretlen. Az értékek oktatási becslések.
- PI: 100 + 1800 × LE/kg + legfeljebb 90 kezelhetőségi pont, kerekítve és 100–999 közé szorítva. Stíluspont: az alkatrésztípusokhoz rendelt pontok összege 0–100 között.
- A műhely a tervezett és a ténylegesen beszerelt alkatrészekkel becsült teljesítményt, nyomatékot és tömeget külön mutatja. A tervezett költség referenciaárból, a tényleges kiadás az idővonal eseményeiből áll elő.
- Az adatmodell és az ER-diagram a [3NF-leírásban](docs/database.md) található.

## REST API és Windows Forms

A nyilvános GET /api/cars, /api/cars/{id}, /api/parts és /api/parts/{id} végpontok JSON-t szolgáltatnak. A listák lapozhatók (page paraméter).

Az asztali kliens a POST /api/admin/session végponton kér tokent adminisztrátori fiókkal. A token négy óráig érvényes, a DELETE /api/admin/session azonnal visszavonja. Az /api/admin/{típus} alatt GET/POST, az /api/admin/{típus}/{id} alatt PUT/DELETE működik. A típusok: brands, models, cars, categories, parts, compatibilities. A listák a q és page paramétereket kezelik. A védett végpontokra Authorization: Bearer fejléc kell.

A helyi adminfiók létrehozásához előbb regisztrálj a weboldalon, majd futtasd a php artisan carhub:admin saját-email parancsot. A desktop/CarhubAdmin/CarhubAdmin.csproj Visual Studióból fordítható .NET Framework 4.8 célkerettel. Windowsra a mappában található build.ps1 is előállítja a CarhubAdmin.exe fájlt. Az appban add meg a Laravel címét és ugyanannak az adminfióknak az adatait. A felület keresést, lapozást, új rekordot, szerkesztést és megerősített törlést támogat. Kapcsolt rekordnál a bal oldali listában lévő azonosítót használd. Helyben HTTP, más gépről HTTPS cím használható.

## Bemutató és tesztelés

1. Nyisd meg az autókatalógust és keress rá a 2014-es BMW 435i Coupéra.
2. Mentsd a saját garázsba, tölts fel képet, készíts tervet, és adj hozzá alkatrészt a Build Trackerhez.
3. Rögzíts vásárlást és beszerelést, majd nézd meg a tervezett és a beszerelt állapotot.
4. A Windows kliensben adminfiókkal keress alkatrészt vagy hozz létre próbakategóriát.
5. Futtasd a php artisan test --compact parancsot. Az automatikus tesztek az adatimportot, a jogosultságokat, az admin API-t, a műhelykereső szűrését és a kalkulátort is ellenőrzik.
