# CARHUB fejlesztési útmutató

- Laravel 12, Blade, Bootstrap, saját CSS, sima JavaScript és MySQL/MariaDB.
- A meglévő grafit–narancs megjelenéshez használd a közös Blade layoutot és űrlapmezőket.
- Új adatbázismezőt migrációval adj hozzá. A korábbi felhasználói rekordokat és privát fotókat fejlesztés közben őrizd meg.
- Mindkét adminfelület ugyanazokat a Laravel-validációkat és jogosultsági szabályokat használja.
- Külső katalógusadat mellé legyen ellenőrizhető forrás. Hiányzó ár, műszaki adat vagy tuninghatás esetén használj üres értéket.
- Futtasd a php artisan test --compact parancsot. A Windows Forms kliens függőségeiről és az adatbázis telepítéséről a README ad tájékoztatást.
