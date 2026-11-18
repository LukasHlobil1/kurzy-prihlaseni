# Kurzy a přihlašování účastníků

Laravel 13 aplikace pro správu nabídky kurzů, účastníků a jejich přihlášek.

## Spuštění

Požadavky: PHP 8.3+, Composer, rozšíření `pdo_sqlite` (výchozí databáze je SQLite, žádný server není potřeba).

```bash
composer setup        # composer install, .env, APP_KEY, migrace + ukázková data
php artisan serve     # http://localhost:8000
```

Ručně krok za krokem:

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate --seed
php artisan serve
```

> Pro MySQL/PostgreSQL stačí upravit `DB_*` v `.env`.

## Automatická kontrola

```bash
php artisan test                    # 40 testů (validace, přihlašování, kapacita, stavy, filtry)
php artisan courses:self-check      # vytvoří kurz, ověří jeho uložení v DB a po sobě uklidí
```

Klíčový test: `tests/Feature/CourseTest::test_course_is_created_and_stored_in_database` – odešle formulář,
ověří přesměrování a že kurz je v tabulce `courses` se správnými hodnotami.

## Datový model

| Tabulka | Sloupce |
|---|---|
| `courses` | `name`, `code` (unique), `capacity` (unsigned int), `starts_at` |
| `participants` | `name`, `email` (unique) |
| `enrollments` | `course_id`, `participant_id`, `enrolled_at`, `status` + unikátní index (`course_id`, `participant_id`) |

Stavy přihlášky (`App\Enums\EnrollmentStatus`):

| Stav | Popis | Obsazuje místo? |
|---|---|---|
| `enrolled` | Přihlášen | ano |
| `completed` | Dokončeno | ano |
| `cancelled` | Zrušeno | ne – místo se uvolní |

Povolené přechody: `enrolled → cancelled/completed`, `completed → enrolled/cancelled`,
`cancelled → enrolled` (jen pokud je volné místo). `cancelled → completed` není povoleno.

## Validační pravidla

- **Kód kurzu je jedinečný** – `Rule::unique` + unikátní index v DB; kód se normalizuje na velká písmena.
- **Kapacita je celé číslo > 0** – `integer|min:1`; při úpravě nelze snížit pod počet obsazených míst.
- **E-mail je platný a jedinečný** – `email:rfc,filter` + `unique`; ukládá se malými písmeny, takže `Jana@x.cz` a `jana@x.cz` jsou stejný e-mail.
- **Nelze se přihlásit dvakrát** – kontrola v `EnrollmentService` + unikátní index v DB.
- **Kapacita nesmí být překročena** – `EnrollmentService` běží v transakci se zámkem řádku kurzu (`lockForUpdate`), takže ani souběžné požadavky kapacitu nepřekročí.

## Struktura

```
app/Enums/EnrollmentStatus.php         stavy přihlášky
app/Services/EnrollmentService.php     přihlášení, změna stavu, hlídání kapacity
app/Exceptions/EnrollmentException.php chybové hlášky přihlašování
app/Models/{Course,Participant,Enrollment}.php
app/Http/Controllers/                  CRUD kurzů a účastníků, přihlášky
app/Http/Requests/                     validace formulářů
app/Console/Commands/CourseSelfCheck.php
resources/views/                       Blade šablony (bez nutnosti npm/Vite)
tests/Feature/                         automatické testy
```

## Funkce

- CRUD kurzů a účastníků
- Přihlášení účastníka do kurzu (detail kurzu → „Přihlásit účastníka“)
- Obsazenost (ukazatel, obsazená / volná místa) a seznam přihlášených se stavy
- Změna stavu přihlášky: zrušit / dokončit / obnovit
- Filtr kurzů podle termínu (od–do), volných míst a fulltextu (název, kód)
