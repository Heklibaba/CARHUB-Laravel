# CARHUB – virtuális garázs és tuningműhely

Laravel 12 / PHP 8.2, Blade, Bootstrap 5.3.3, saját CSS és sima JavaScript. A fejlesztésre kijelölt projekt a CARHUB-Laravel mappa. A korábbi CARHUB mappa referencia és helyi biztonsági mentések helye.

## Helyi indítás

PHP 8.2 vagy újabb, Composer és PDO szükséges. A Bootstrap, a saját stíluslap és a JavaScript a public mappából töltődik be.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
New-Item -ItemType File database/database.sqlite
php artisan migrate
php artisan db:seed --class=DemoCatalogSeeder
php artisan serve
```

A böngészőben nyisd meg a http://127.0.0.1:8000 címet. A katalógus egyértelműen jelölt demóadatokat tartalmaz. Saját fiókot a Regisztráció oldalon hozhatsz létre.

## Ami működik

- Magyar főoldal, mobilmenü, autókatalógus, márka/modell/kivitel keresés, évjárat- és karosszériaszűrés, lapozás.
- Regisztráció, bejelentkezés, kilépés, alap profil. Hash-elt jelszó, CSRF, belépési próbálkozások korlátozása.
- Saját garázs; katalógusból előtöltött vagy kézzel felvett autó, szerkeszthető gyári adatokkal, színnel és opcionális óraállással.
- Tuningműhely négy kiinduló presettel; kompatibilis alkatrészek és mennyiségek; külön mentett és visszatölthető konfigurációk.
- Szín-, felni-, spoiler- és bodykitterv szöveges választásokkal. Ezek mentett tervadatok: nincs fotómanipuláció, AI vagy 3D.
- Becsült teljesítmény, nyomaték, tömeg, 0–100 km/h modellbecslés, PI és stíluspont; referenciaáras költség.
- Build Tracker: tervezett, megrendelt, megvásárolt, beszerelt, eltávolított, törölt állapotok; dátumozott események, megjegyzések és tényleges kiadások.
- Több saját fotó, előnézet, képaláírás, sorrend és törlés. Egyszerre öt kép választható ki. A borító a galériában jelölhető ki.
- Külön adminfelület márkákhoz, modellekhez, autókhoz, kategóriákhoz, alkatrészekhez és kompatibilitásokhoz: felvitel, listázás, módosítás, törlés.

## A fontos fájlok

- `routes/web.php`: nyilvános, vendég és bejelentkezett útvonalak.
- `app/Http/Controllers/`: a hét funkciókör controllerei. Nincs általános repository vagy külön frontend keretrendszer.
- `app/Models/`: a 13 üzleti tábla Eloquent modelljei és kapcsolatai.
- `app/Policies/GarageCarPolicy.php`: saját garázsautók hozzáférése; más tulajdonosnak 404.
- `app/Services/BuildCalculator.php`: egyetlen közös szerveroldali becslési szabályrendszer.
- `resources/views/`: közös layout, fejléc/lábléc, oldalanként külön Blade nézetek. A `components/field.blade.php` az egységes űrlapmező.
- `public/assets/css/style.css`, `public/assets/js/main.js`: saját frontend.
- `database/migrations/*_create_carhub_tables.php`: új adatmodell; nem módosítja vagy törli a korábbi users rekordokat.
- `database/seeders/DemoCatalogSeeder.php`: jelölt, ismételten is futtatható demóadatok.
- `tests/Feature/CarhubTest.php`, `tests/Unit/BuildCalculatorTest.php`: az üzleti folyamatok ellenőrzései.

## Adatmodell és 3NF

A 13 üzleti tábla: users, brands, car_models, cars, garage_cars, tuning_categories, tuning_parts, garage_car_tuning_parts, configurations, configuration_parts, part_compatibilities, build_steps, garage_car_images. A Laravel infrastruktúra táblái ezen felül léteznek.

A katalógusautó márkáját és modelljét a kapcsolatok adják. A kézzel felvett autó saját márka- és modellnevet tárol; az alkatrész adatai nem ismétlődnek a konfigurációs kapcsolótáblában; a fotók külön sorok. A referenciaár az alkatrészhez, a tényleges kifizetés az adott buildeseményhez tartozik. A kompatibilitási és konfigurációs párok egyediek. A saját autó törlése a gyermekadatokat kaszkádosan törli; használt katalógusadatot az adatbázis idegen kulcsa védi.

A tervhez tartozó egyedi színkód, felni-/spoiler-/bodykit-leírás atomi konfigurációs adat. Teljes vizuális választékkatalógus még nincs; a három szöveges választás önmagában nem módosítja a stíluspontot. A stíluspontot a kiválasztott alkatrészek adják.

A fotók szándékosan a privát `storage/app/private/garage` mappába kerülnek, és tulajdonost ellenőrző route szolgálja ki őket, nem nyilvános storage symlink. JPG/PNG/WebP, legfeljebb 5 MB és 8000×8000 pixel engedélyezett.

## MySQL előkészítés

A migrációkat SQLite-on és XAMPP MariaDB 10.4-en ellenőriztük.

Új, üres MySQL-adatbázis létrehozása után a saját `.env`-ben állítsd be a kapcsolatot (a jelszót ne tedd Gitbe):

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=carhub
DB_USERNAME=carhub
DB_PASSWORD=
```

```powershell
php artisan config:clear
php artisan migrate
php artisan db:seed --class=DemoCatalogSeeder
```

Másik gépen előbb `composer install`, `.env.example` másolása `.env` néven és `php artisan key:generate` szükséges. A megfelelő PDO-bővítmény legyen bekapcsolva. A session/cache fájlalapú, a queue szinkron.

## Adminisztrátor

Előbb regisztrálj normál fiókot, majd a szerveren terminálból:

```powershell
php artisan carhub:admin sajat-email-cimed
```

A parancs meglévő fióknak ad adminjogot; nyilvános regisztrációból ezt nem lehet kérni. Az Admin menüpont csak adminnak látható, az útvonalakat külön jogosultságellenőrzés védi.

## A becslés módszere – edu-v2

Oktatási, játékos modell, nem hitelesített autótechnikai számítás. A seederben szereplő hatások és árak demóadatok.

- Lóerő = gyári lóerő + alkatrészenként a megadott eltérés × mennyiség; legalább 1 LE.
- Nyomaték = gyári nyomaték + megadott eltérések. Hiányzó alapadat vagy kiválasztott hatás esetén az érték ismeretlen.
- Tömeg = gyári tömeg + alkatrészenként a megadott eltérés × mennyiség; legalább 300 kg.
- Tervköltség = referenciaár × mennyiség összege. Nem a tényleges vásárlási költség.
- PI = kerekítve 100 + 1800 × LE/kg + legfeljebb 90 kezelhetőségi pont, 100–999 közé korlátozva. A kezelhetőségi pontok alkatrésztípusonként adódnak hozzá.
- 0–100 modellbecslés = 1,8 + 0,9 × kg/LE másodperc, legalább 2 s, egy tizedesre kerekítve. Nem kezeli a hajtást, váltást, tapadást vagy légellenállást, így nem valódi gyorsulás-előrejelzés.
- Stíluspont = kiválasztott alkatrésztípusok stíluspontjainak összege, 0–100 közé korlátozva; a mennyiség nem sokszorozza.
- A spoiler demóalkatrész lóerőváltozása 0. A szabály nem következtet alkatrésznévből teljesítményre.

A kliensoldali előnézet és a szerver számításai ugyanazt a módszert használják; a konfiguráció verzióazonosítója mentésre kerül. A mentett kiválasztás visszatöltődik, az aktuális katalógus referenciaáraival/hatásértékeivel számol. A korábbi ár nem történeti árajánlatként tárolódik.

## Build Tracker szabályok

Tervezett → megrendelt → megvásárolt → beszerelt → eltávolított. Közvetlenül tervezettről megvásároltra is lehet váltani. Tervezett és megvásárolt elemből törölt állapot is lehetséges; eltávolított elem újra beszerelhető vagy törölt lehet. Törölt állapotból újra tervezett állapotba léphet. Az előző eseménynél korábbi dátum, jövőbeli dátum és negatív költség tiltott. Azonos dátumnál az eseményazonosító tartja a sorrendet. A törölt állapot az eseményelőzményeket és költségeket megőrzi.

Minden eseményben a most ténylegesen kifizetett összeget add meg, ne az összes addigi kiadást. A konfiguráció törlése és a gyári preset nem módosítja a buildeseményeket. Egy alkatrésztípus csak egyszer szerepelhet az adott autó buildjében, 1–10 darabos mennyiséggel.

## Ellenőrzés

```powershell
C:\xampp\php\php.exe artisan test --compact
C:\xampp\php\php.exe artisan route:list --except-vendor
```

A teljes csomag 18 sikeres tesztet és 137 assertiont tartalmaz. Friss, memóriabeli SQLite-adatbázison vizsgálja a regisztrációt, belépést, tulajdonosi elkülönítést, keresést, garázs CRUD-ot, kompatibilitást, konfigurációmentést, tracker eseményeket, képeket, kaszkádos törlést, adminjogot és a becslési képletet. A teszt nem írja át a helyi adatbázist.

## Tudatosan későbbi részek

Nincs C# Windows Forms kliens vagy hozzá API, jelszó-visszaállítás, e-mail-hitelesítés, 3D vagy AI-látványterv, hitelesített tuninghatás-adatbázis, illetve teljes külön táblás vizuális választékkatalógus. A webes admin már a Laravelben működik; a Windowsos kliens külön projektfeladat.

## Vizuális és teljesítményellenőrzés

A design-taste-frontend shoot.mjs eszközével 1440, 1024, 820, 768 és 390 pixel szélességen készültek képek a főoldalról, továbbá asztali katalógus- és mobil belépési kép. A shots mappában találhatók. A mobilon törő funkciósorszámokat javítottuk. A főoldal két képe és a Bootstrap helyben töltődik be.

A legutóbbi teljes gate eredménye GATE: FAIL 29 (2. kör a korábban nyitva maradt 3 körből). Nincs waiver. A részletes nyitott hibák a .taste-skill/gate.json és .taste-skill/gate/consistency/report.json fájlokban szerepelnek. Az ellenőrző többek között szigorú egyképernyős szakaszmagasságokat, teljes szélességű termékfotót, más oszlopigazítást, fókuszjelzéseket és lezáró CTA-t kér; a magyar címszövegek egy részét sem ismeri fel. A felület nem kapott teljes vizuális PASS minősítést. Az alkalmazásoldalakon szándékosan tartalomhoz igazodó űrlapokat és listákat használunk, nem kényszerítjük őket teljes képernyős marketingblokkokba.

A perf.mjs mérése 1440 és 390 szélességen: nincs hibás kérés, blokkoló feladat vagy WebGL. A mért LCP megközelítőleg 300 ms, az átvitel kevesebb mint 1 MB; ezek helyi CPU-mérések, nem éles környezeti teljesítményígéretek. A CSS-méret a teljes Bootstrap miatt FAIL, a mobilhoz képest nagy forrásképek WARN minősítést kaptak. A külön teljes Bootstrap CSS megtartása a projekt technológiai döntése; a későbbi csökkentés és reszponzív képméretek még optimalizálási feladatok.

A fotók Unsplash illusztrációk: hero-road.jpg és catalog-sport.jpg (photo-1503376780353-7e6692767b70), garage-road.jpg (photo-1533473359331-0135ef1b58bf), catalog-urban.jpg (photo-1492144534655-ae79c964c9d7), catalog-touring.jpg (photo-1519641471654-76ce0107ad1b). A demómodellek fotói nem az adott fiktív típus műszaki azonosítására szolgálnak. Valós katalógushoz saját vagy megfelelően licencelt típusazonos képek és ellenőrzött specifikációk kellenek.

A vizuális irány az eredeti türkiz, Bricolage Grotesque / Figtree betűpár és autófotók továbbfejlesztése: világos háttér, nagyobb címsorok, egységes űrlapok és kártyák. A picture-develops pillanat és az eredeti motion réteg megmaradt. A szövegek közvetlen, magyar autós nyelvet használnak. Nincs kitalált értékelés, eladási állítás vagy vállalati adat. Végleges domain nincs beállítva.
Az új változat helyi előnézete a 8001-es porton fut. A 8000-es porton egy korábbi CARHUB-példány működött, azt nem állítottuk le.

## Kompakt grafit–narancs felület

A jóváhagyott 3. látványterv alapján sötét grafit felület, narancs kiemelések és 184 px széles oldalsó navigáció készült. A felület kisebb címsorokat (a garázsadatlap főcíme 36 px), 14,5 px asztali alapszöveget, tömörebb kártyákat és térközöket használ. Nincs CSS zoom vagy a teljes oldalra tett scale transzformáció. Mobilon a mezők szövege 16 px és a fő kezelőelemek legalább 44 px magasak; a menü nyitható, Escape-pel zárható, megnyitva a háttér inert.

A garázsadatlap balra fotót és gyári adatokat, jobbra a valódi mentett tervek és tervezett/megvásárolt buildalkatrészek összefoglalóját mutatja. Az autószerkesztés összecsukható, a mentett konfigurációk és saját fotók külön hivatkozható részekben maradtak. A törlés külön lenyitható blokkban található. A backend, adatbázisséma, hozzáférési szabályok és meglévő adatok nem változtak.

A megújult fájlok a közös layout, fejléc/lábléc, garage/show.blade.php, az új icon.blade.php és ui-icons.svg, valamint a saját CSS/JS. A stíluslap és a JavaScript verziózott URL-t kap, így frissítéskor az új fájl töltődik be. A korábbi fájlok mentése a CARHUB/.tools/backup-before-compact-ui mappában van.

Ellenőrzés: teljes csomag 18 sikeres teszt, 137 assertion; a végső Blade-igazítás után az érintett feature tesztek 14 sikeres tesztet és 109 assertiont adtak. A JavaScript szintaktikai ellenőrzése sikeres. A főoldal és az SVG ikonkészlet HTTP 200. Asztali (1440), tablet (768) és mobil (390) garázsképek, illetve asztali katalóguskép készültek a shots/compact-* fájlokban. A garázsképek olvasási célú privát HTML-pillanatképből készültek, a saját fotókhoz szükséges hitelesített hozzáférés megőrzésével; az adatok nem változtak. A teljes oldalas fotóeszköz a későbbi képernyőszeleteken elrejti a fix oldalsávot, ezért a hosszú képen a sáv csak az első részben látszik; az alkalmazásban rögzített marad.

A design skill utolsó ellenőrzési eredménye GATE: OPEN 32 (a három kör elfogyott), nem teljes vizuális PASS. A jelentés a .taste-skill/gate.json fájlban olvasható, nincs waiver. A megmaradt jelzések között szerepelnek a marketingoldalak teljes képernyős magassági és igazítási szabályai, Bootstrap fókuszszabályok és korábbi fordulókból megtartott jelzések. A kifejezetten kért kompakt alkalmazáselrendezés érdekében nem növeltük vissza a blokkokat teljes képernyősre. A korábbi teljesítménymérés CSS-méret jelzése sem tekinthető kijavítottnak pusztán ettől a dizájnváltástól.
