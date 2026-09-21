# Security Policy

## Támogatott verziók

A Ticky nem verziózott könyvtár, hanem folyamatosan fejlesztett alkalmazás:
mindig a [`main`](https://github.com/Davedka/Ticky/tree/main) branch legutolsó,
Render-en élesített állapota a támogatott. Korábbi verzióknak nincs
biztonsági utókövetése.

## Biztonsági hiba bejelentése

**Kérjük, NE nyiss publikus GitHub Issue-t biztonsági résre** – az sebezhető
állapotban hagyná a suli élesben futó rendszerét, amíg javítjuk.

Írj helyette közvetlenül: **tickysupport@gmail.com**, tárgyban `[SECURITY]`
jelöléssel. Amit érdemes mellékelni:

- az érintett végpont vagy oldal (pl. `/api/admin/orarend/import`)
- a lépések, amikkel reprodukálható
- mit érhetnél el vele (pl. mások adatának olvasása, admin funkció elérése
  bejelentkezés nélkül)

**Amire számíthatsz:**

- visszaigazolás néhány napon belül
- a hiba súlyosságától függő javítási határidő – kritikus (pl. hitelesítés
  megkerülése, adatbázis-hozzáférés) esetén napokon belül, alacsonyabb
  súlyosságnál a következő rendes frissítéssel
- ha szeretnéd, a javítás után nyilvános köszönet a CHANGELOG-ban

## Amit ez a projekt már kezel

Ezek nem "jelentendő hibák", tudatos tervezési döntések – dokumentálva a
[`CLAUDE.md`](CLAUDE.md)-ban:

- a `SUPABASE_SERVICE_KEY` kizárólag szerveroldalon, environment változóból
  él, kliensoldali kódba sosem kerül
- a böngésző sosem ír közvetlenül a Supabase-be, minden írás a PHP backendet
  keresztül megy
- CSRF-token minden állapotváltó admin-kérésen
- rate limit a bejelentkezésen és a support űrlapon
- Row Level Security minden publikusan olvasható Supabase táblán

Ha ezek közül találsz megkerülhetőt, **az az, amit jelenteni érdemes.**
