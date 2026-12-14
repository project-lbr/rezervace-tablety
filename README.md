# Rezervační systém na tablety

**Autor:** Libor Vysloužil  
**Předmět:** Programování webových aplikací  
**Akademický rok:** 2026/2027

## K čemu aplikace slouží

Webová aplikace, ve které si učitelé rezervují školní tablety pro výuku.
Učitel si v přehledu ověří, které tablety jsou v daném termínu volné, a jedním
formulářem zarezervuje jeden nebo celou sadu pro třídu. Systém hlídá, aby jeden
tablet neměli dva učitelé současně, a nepustí k rezervaci tablety v opravě ani
vyřazené. Správce ICT eviduje zařízení a jejich stav, vidí a ruší rezervace
všech učitelů a zakládá jejich účty.

## Co aplikace umí

**Učitel (i správce)**

- přihlášení e-mailem a heslem, odhlášení
- přehled zařízení s informací, zda jsou v zadaném termínu volná, a kdo má
  obsazená (číslo rezervace, učitel, třída, čas)
- vytvoření rezervace: více zařízení najednou, začátek a konec (datum a čas),
  třída a účel; z přehledu jde rovnou přejít s vybranými zařízeními a termínem
- seznam vlastních rezervací (budoucí a probíhající, minulé, všechny) a zrušení
  budoucí rezervace

**Správce**

- seznam zařízení, přidání a úprava zařízení
- změna stavu zařízení (v provozu, v opravě, vyřazené) s výpisem dotčených
  budoucích rezervací a potvrzením
- seznam rezervací všech učitelů s filtrem podle období a učitele, zrušení
  kterékoli budoucí rezervace
- založení účtu učitele, deaktivace a opětovná aktivace účtu

**Systém**

- odmítne rezervaci obsazeného zařízení a vypíše, které zařízení s jakou
  rezervací koliduje (číslo, učitel, třída, termín)
- navazující termíny (konec 9:40, začátek 9:40) kolizí nejsou
- zařízení v opravě a vyřazené nenabízí a nepřijme je ani v podvrženém požadavku
- odmítne termín v minulosti, konec, který není později než začátek, rezervaci
  delší než 7 dní a začátek víc než 90 dní dopředu
- oprávnění kontroluje na serveru: stránky správce vrací učiteli 403, učitel
  nezruší cizí rezervaci ani změnou `id` v požadavku
- akce měnící data jen metodou POST s CSRF tokenem, po zpracování přesměrování
  (Post/Redirect/Get)

## Jak aplikaci spustit

Aplikace běží v Dockeru (místo XAMPP, po dohodě s vyučujícím). Soubor
`compose.yaml` spustí tři kontejnery: webový server s PHP 8.2, databázi
MariaDB 10.11 a phpMyAdmin.

**Co je potřeba:** Docker s pluginem Compose (příkaz `docker compose`) a
připojení k internetu při prvním spuštění (stahují se obrazy a instaluje se
rozšíření PDO). PHP ani MySQL v systému instalované být nemusí.

**Volné porty:** 80 (aplikace) a 8080 (phpMyAdmin). Pokud na počítači běží
XAMPP nebo jiný webový server, nejdřív ho vypněte, jinak se kontejnery
nespustí. Oba porty jsou otevřené jen na adrese `127.0.0.1`, takže aplikace
a phpMyAdmin jsou dostupné pouze z vlastního počítače, ne z okolní sítě.
Databáze ven port nemá vůbec, aplikace i phpMyAdmin se k ní připojují uvnitř
Dockeru.

1. Naklonujte repozitář a přejděte do jeho složky:
   ```bash
   git clone https://github.com/project-lbr/rezervace-tablety.git
   cd rezervace-tablety
   ```
2. Vytvořte lokální konfiguraci. Hodnoty ve vzoru už odpovídají kontejnerům, nic neupravujte:
   ```bash
   cp config/config.example.php config/config.php
   ```
3. Spusťte kontejnery:
   ```bash
   docker compose up -d
   ```
   První start trvá asi minutu. Webový server je připravený, až
   `docker compose logs web` vypíše řádek obsahující `apache2 -D FOREGROUND`.
4. Otevřete phpMyAdmin na `http://localhost:8080` a přihlaste se: uživatel
   `root`, heslo `root`. Na úvodní stránce, bez vybrané databáze, otevřete
   záložku Import a naimportujte `db/schema.sql`, poté `db/seed.sql`.
5. Otevřete aplikaci na `http://localhost/`

Kořenem webového serveru je složka `public/`. Ostatní části projektu
(`src/`, `config/`, `db/`, `.git/`) leží mimo ni a z prohlížeče se otevřít
nedají.

**Ukončení a obnovení dat**

- `docker compose down` zastaví kontejnery, data v databázi zůstanou.
- `docker compose down -v` smaže i databázi. Při dalším spuštění je potřeba
  znovu provést krok 4.
- Na Linuxu může `docker` vyžadovat `sudo`, pokud uživatel není ve skupině `docker`.

## Přihlašovací údaje k ukázkovým účtům

| Role | E-mail | Heslo |
|---|---|---|
| Správce | `spravce@skola.test` | `Spravce2026` |
| Učitel | `eva.mala@skola.test` | `Ucitel2026` |

Heslo `Ucitel2026` mají všichni ukázkoví učitelé (`tomas.vesely@skola.test`,
`lucie.kratka@skola.test`, `jiri.pokorny@skola.test` a další, viz
`db/seed.sql`). Účet `pavel.tichy@skola.test` je záměrně neaktivní a přihlásit
se nedá. Všechna jména a e-maily jsou smyšlené, doména `skola.test` je vyhrazená
a nikomu nepatří.

## Datový model

![Schéma databáze](docs/schema.png)

Databáze má čtyři tabulky. `uzivatel` obsahuje učitele i správce, liší se
sloupcem `role`, protože správce se přihlašuje stejně a také může rezervovat.
`rezervace` patří jednomu uživateli a nese termín, třídu a účel. Jedna
rezervace může obsahovat více zařízení a jedno zařízení je v mnoha rezervacích,
proto vztah M:N mezi `rezervace` a `zarizeni` řeší vazební tabulka
`rezervace_zarizeni` s primárním klíčem z obou sloupců (stejné zařízení nejde
do jedné rezervace přidat dvakrát). Nic se nemaže: zařízení se vyřazuje
sloupcem `stav`, uživatel deaktivuje sloupcem `aktivni` a rezervace ruší
vyplněním `zruseno_v` a `zrusil_id`, takže historie zůstává. Cizí klíče na
uživatele a zařízení mají `ON DELETE RESTRICT`, `CHECK (konec > zacatek)` je
pojistka navíc k validaci v PHP a indexy `rezervace(zacatek, konec)`
a `rezervace_zarizeni(zarizeni_id)` zrychlují hledání kolizí.

Obrázek se generuje skriptem `docs/schema.py` (matplotlib):
`python3 docs/schema.py`.

Celá dokumentace je i v PDF: [docs/dokumentace-projektu.pdf](docs/dokumentace-projektu.pdf)
(zadání, README, návrh, popis řešení a celý zdrojový kód) a zkrácená verze na
tři strany [docs/dokumentace-tldr.pdf](docs/dokumentace-tldr.pdf).

Podrobný popis celého řešení (všechny soubory a funkce, chování databáze,
dotazy na kolize, transakce, bezpečnost a otázky ke kolokviu) je
v [docs/popis-reseni.md](docs/popis-reseni.md).

## Vlastní rozhodnutí

- **Zařízení jde do opravy nebo se vyřadí:** správce před změnou stavu uvidí
  všechny budoucí (ještě nezačaté) rezervace s tímto zařízením a změnu musí
  potvrdit. Z rezervací s více zařízeními se pak zařízení odebere, rezervace,
  kde bylo jediné, se zruší (jako rušitel se zapíše správce a vazba na zařízení
  zůstane kvůli historii). Probíhající a minulé rezervace se nemění.
- **Zrušená rezervace se nemaže, jen označí** časem zrušení a tím, kdo rušil
  (učitel, nebo správce). Kontrola kolizí zrušené rezervace ignoruje. Zrušit
  jde jen rezervaci, která ještě nezačala.
- **Správce může rezervovat** stejným formulářem jako učitel. Rezervace je
  vedená na jeho účet a platí pro ni stejná pravidla.
- **Délka rezervace:** nejvýše 7 dní a se začátkem nejvýše 90 dní dopředu.
  Limity jsou v `config/config.php` (`max_delka_hodin`, `max_dni_dopredu`).
- **Účty se nemažou**, správce je může deaktivovat. Neaktivní uživatel se
  nepřihlásí a jeho rozjeté přihlášení přestane platit hned.
- **Čas:** MariaDB v Dockeru běží v UTC, PHP v `Europe/Prague`. Okamžik „teď“
  se proto počítá v PHP a do dotazů předává jako parametr, `NOW()` se
  v aplikaci nepoužívá.

## Použité technologie

- PHP 8.2 (obraz `php:8.2-apache`, kód vyžaduje PHP 8.1+), PDO s připravenými dotazy
- MariaDB 10.11 (pro projekt totéž co MySQL), InnoDB, `utf8mb4_czech_ci`
- Apache 2.4, Docker Compose, phpMyAdmin
- vlastní CSS bez frameworku (responzivní, světlé téma), malý
  JavaScript jen pro pohodlí (minimum v kalendáři, „vybrat vše“, potvrzení
  zrušení); aplikace funguje i bez něj
- Python 3 s matplotlib jen pro vykreslení `docs/schema.png`

## Použití AI

Návrh (`docs/navrh.html`) i celé řešení vygeneroval Claude Code (model Claude
Opus) podle zadání a návrhu: databázové schéma, ukázková data, PHP kód,
šablony, CSS, ER diagram i tento README. Hashe hesel v `db/seed.sql` nejsou
vymyšlené, spočítalo je PHP v kontejneru přes `password_hash()`. Claude Code
také ověřil funkčnost skriptem s `curl` (přihlášení obou rolí, vytvoření
rezervace, kolize, navazující termín, podvržené zařízení v opravě, zrušení
cizí rezervace, 403 pro učitele) a prohlédl vzhled v prohlížeči.

## Stav dokončení

Hotové jsou všechny požadavky ze zadání včetně dobrovolné ochrany CSRF.

Známá omezení:

- Termíny v `db/seed.sql` počítá databáze z `CURDATE()` v UTC. Při importu
  mezi půlnocí a 1:00 (v létě 2:00) českého času se ukázková data posunou
  o den dřív. Na funkci to vliv nemá.
- Přihlášení nemá omezení počtu pokusů a správce nemůže učiteli změnit heslo
  ani upravit jméno (jen založit a deaktivovat účet).
