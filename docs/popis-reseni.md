# Popis řešení

Podrobný popis toho, jak aplikace funguje: z čeho se skládá, co dělá každý
soubor a funkce, jak se chová databáze a proč je to navržené právě takto.
Na konci jsou otázky, které můžou padnout u kolokvia, i s odpověďmi.

Obsah:

1. [Jak je aplikace poskládaná](#1-jak-je-aplikace-poskládaná)
2. [Průběh jednoho požadavku](#2-průběh-jednoho-požadavku)
3. [Databáze](#3-databáze)
4. [Důležité dotazy krok po kroku](#4-důležité-dotazy-krok-po-kroku)
5. [Transakce a zámky](#5-transakce-a-zámky)
6. [Čas a časová pásma](#6-čas-a-časová-pásma)
7. [Soubory a funkce v src/ a config/](#7-soubory-a-funkce-v-src-a-config)
8. [Stránky v public/](#8-stránky-v-public)
9. [Šablony v templates/](#9-šablony-v-templates)
10. [Bezpečnost](#10-bezpečnost)
11. [Ukázková data](#11-ukázková-data)
12. [Otázky ke kolokviu](#12-otázky-ke-kolokviu)

---

## 1. Jak je aplikace poskládaná

Aplikace je napsaná v čistém PHP bez frameworku a je rozdělená do tří vrstev:

| Složka | Co obsahuje | Pravidlo |
|---|---|---|
| `public/` | stránky, které se otevírají v prohlížeči (jedna stránka = jeden soubor), CSS, JS | stránka zkontroluje přístup, zpracuje vstup, zavolá logiku a vloží šablonu |
| `src/` | logika: funkce pro práci s databází, validaci, přihlášení | žádné HTML |
| `templates/` | HTML šablony | žádné dotazy do databáze, každý výstup přes `e()` |
| `config/` | konfigurace a společný start (`bootstrap.php`) | `config.php` je v `.gitignore` |
| `db/` | `schema.sql` (struktura) a `seed.sql` (ukázková data) | jde spustit opakovaně |

Z prohlížeče je dostupná jen složka `public/`. Logika je v samostatných
souborech podle toho, čeho se týká (`zarizeni.php`, `rezervace.php` …), a je
psaná jako obyčejné funkce, stejně jako `helpers.php` v kostře. Jediná třída
je `Database` z kostry.

Proč takto: oddělení logiky a šablon chce zadání. Výhoda je, že šablona jen
vypisuje připravená data, takže se nedá zapomenout na kontrolu oprávnění
„někde v HTML“, a logiku jde používat z více stránek (např. `seznamRezervaci()`
používá Moje rezervace i výpis pro správce).

## 2. Průběh jednoho požadavku

Každá stránka v `public/` má stejnou kostru. Na příkladu `rezervace-nova.php`:

```
1. require config/bootstrap.php     načte src/, konfiguraci, nastaví pásmo, spustí session
2. vyzadujPrihlaseni()              nepřihlášeného přesměruje na prihlaseni.php
3. if (jePost()) {
4.     overCsrf()                   bez platného tokenu skončí 403
5.     overRezervaci($_POST, ted()) validace polí, vrací [$data, $chyby]
6.     vytvorRezervaci(...)         transakce: zámek, kontrola stavu a kolizí, INSERT
7.     úspěch → flash() + redirect('moje-rezervace.php')      (PRG)
8.     chyba  → pokračuje se dál a formulář se vykreslí znovu s chybami
9. }
10. načtení dat pro formulář (zařízení v provozu, obsazenost)
11. stranka('rezervace-formular', [...], 200 nebo 422)
```

**Post/Redirect/Get (PRG):** po úspěšném POST se vždy přesměruje. Kdyby se
stránka po POST rovnou vykreslila, obnovení stránky (F5) by formulář odeslalo
znovu a vznikla by druhá rezervace. Zpráva „Rezervace byla vytvořena“ se proto
uloží do session funkcí `flash()` a vypíše ji až stránka, na kterou se
přesměrovalo.

**Stavové kódy:** 200 normálně, 302 přesměrování, 403 nemáte oprávnění nebo
neplatný CSRF token, 404 záznam neexistuje, 405 špatná metoda (GET místo POST),
422 formulář obsahuje chyby.

## 3. Databáze

Databáze `rezervace_tablety`, úložiště InnoDB (umí cizí klíče a transakce),
kódování `utf8mb4` s českým řazením `utf8mb4_czech_ci` (správně řadí
„Č“ za „C“ a „ch“ za „h“).

![Schéma databáze](schema.png)

### Tabulky

**`uzivatel`**: učitelé i správce v jedné tabulce.

| Sloupec | Typ | Význam |
|---|---|---|
| `id` | INT UNSIGNED, PK, AUTO_INCREMENT | identifikátor |
| `jmeno`, `prijmeni` | VARCHAR(60) | |
| `email` | VARCHAR(190), UNIQUE | přihlašovací jméno; dva účty nesmí mít stejný |
| `heslo_hash` | VARCHAR(255) | výsledek `password_hash()`; dnes 60 znaků, ale algoritmus se může změnit |
| `role` | ENUM('ucitel','spravce') | rozlišuje oprávnění |
| `aktivni` | TINYINT(1) | 0 = nepřihlásí se; místo mazání účtu |
| `vytvoreno` | DATETIME | |

**`zarizeni`**: tablety.

| Sloupec | Typ | Význam |
|---|---|---|
| `id` | INT UNSIGNED, PK | |
| `inventarni_cislo` | VARCHAR(30), UNIQUE | např. TAB-001 |
| `nazev`, `model` | VARCHAR(100) | |
| `stav` | ENUM('v_provozu','v_oprave','vyrazene') | jen `v_provozu` jde rezervovat |
| `poznamka` | TEXT NULL | |
| `vytvoreno`, `upraveno` | DATETIME | `upraveno` se aktualizuje samo (`ON UPDATE CURRENT_TIMESTAMP`) |

**`rezervace`**: jedna rezervace patří jednomu uživateli.

| Sloupec | Typ | Význam |
|---|---|---|
| `id` | INT UNSIGNED, PK | číslo rezervace, ukazuje se i v hláškách o kolizi |
| `uzivatel_id` | FK → uzivatel.id | kdo rezervoval |
| `zacatek`, `konec` | DATETIME | termín |
| `trida` | VARCHAR(20) | např. 7.B |
| `ucel` | VARCHAR(255) | |
| `vytvoreno` | DATETIME | |
| `zruseno_v` | DATETIME NULL | NULL = platná, vyplněné = zrušená |
| `zrusil_id` | FK → uzivatel.id, NULL | kdo zrušil (učitel, nebo správce) |

**`rezervace_zarizeni`**: vazební tabulka pro vztah M:N.

| Sloupec | Typ | Význam |
|---|---|---|
| `rezervace_id` | PK + FK → rezervace.id | |
| `zarizeni_id` | PK + FK → zarizeni.id | |

### Vztahy

- **uzivatel 1 : N rezervace** (vytváří): jeden učitel má mnoho rezervací,
  rezervace má právě jednoho učitele.
- **uzivatel 0..1 : N rezervace** (zrušil): nezrušená rezervace nemá rušitele.
- **rezervace M : N zarizeni**: rezervace může obsahovat víc tabletů a jeden
  tablet je v mnoha rezervacích (v různých časech). Relační databáze M:N
  přímo neumí, proto vazební tabulka, kde každý řádek znamená „zařízení X je
  v rezervaci Y“.

### Integritní omezení a jejich chování

| Omezení | Co dělá v databázi |
|---|---|
| `PRIMARY KEY (rezervace_id, zarizeni_id)` | složený klíč; stejné zařízení nejde vložit do jedné rezervace dvakrát, INSERT by skončil chybou |
| `UNIQUE (email)`, `UNIQUE (inventarni_cislo)` | duplicitní hodnotu databáze odmítne; aplikace to kontroluje i předem, aby mohla vypsat srozumitelnou hlášku |
| `CHECK (konec > zacatek)` | databáze odmítne rezervaci, kde konec není po začátku, i kdyby PHP kontrolu vynechalo (MariaDB 10.2+ CHECK opravdu vynucuje) |
| `FK rezervace.uzivatel_id → uzivatel ON DELETE RESTRICT` | uživatele, který má rezervace, nejde smazat; proto se jen deaktivuje |
| `FK rezervace_zarizeni.zarizeni_id → zarizeni ON DELETE RESTRICT` | zařízení s historií nejde smazat; proto se jen vyřazuje |
| `FK rezervace_zarizeni.rezervace_id → rezervace ON DELETE CASCADE` | kdyby se rezervace přece jen smazala (třeba ručně v phpMyAdminu), zmizí s ní i její vazby, nezůstanou „sirotci“ |
| `ON UPDATE CASCADE` u všech FK | kdyby se změnilo id v rodičovské tabulce, změní se i v odkazech |

### Indexy

| Index | K čemu |
|---|---|
| `rezervace (zacatek, konec)` | dotazy „které rezervace zasahují do termínu“ |
| `rezervace (uzivatel_id)` | Moje rezervace (InnoDB index pro FK vytváří stejně) |
| `rezervace_zarizeni (zarizeni_id)` | hledání kolizí jde od zařízení; primární klíč začíná `rezervace_id`, takže pro hledání podle zařízení by nepomohl |
| `zarizeni (stav)` | výběr zařízení v provozu |

### Proč se nic nemaže

Zadání chce, aby vyřazením zařízení zůstala historie rezervací. Stejný princip
je použitý všude: zařízení má `stav`, uživatel `aktivni`, rezervace
`zruseno_v`. Výhody: zůstane přehled, kdo co kdy měl a kdo co zrušil, a cizí
klíče s `RESTRICT` zaručují, že se historie omylem nesmaže. Nevýhoda: všechny
dotazy na platné rezervace musí mít podmínku `zruseno_v IS NULL`.

### Opakovaný import

`schema.sql` nejdřív smaže tabulky (`DROP TABLE IF EXISTS`) v opačném pořadí,
než se vytvářejí: první vazební tabulka, protože odkazuje na ostatní. Kdyby se
nejdřív mazala `zarizeni`, cizí klíč z `rezervace_zarizeni` by to nedovolil.
`seed.sql` vkládá řádky s pevnými `id`, aby šlo vazby spárovat, a termíny píše
relativně (`CURDATE() + INTERVAL 2 DAY + INTERVAL '8:50' HOUR_MINUTE`), aby
budoucí rezervace byly budoucí i v den hodnocení.

## 4. Důležité dotazy krok po kroku

### Kolize termínů (`najdiKolize`, `SQL_OBSAZENI` v `src/rezervace.php`)

```sql
SELECT rz.zarizeni_id, z.inventarni_cislo, z.nazev,
       r.id AS rezervace_id, r.zacatek, r.konec, r.trida, u.jmeno, u.prijmeni
FROM rezervace_zarizeni rz
JOIN rezervace r ON r.id = rz.rezervace_id
JOIN zarizeni z  ON z.id = rz.zarizeni_id
JOIN uzivatel u  ON u.id = r.uzivatel_id
WHERE r.zruseno_v IS NULL          -- zrušené nevadí
  AND r.zacatek < ?                -- konec nové rezervace
  AND r.konec   > ?                -- začátek nové rezervace
  AND rz.zarizeni_id IN (?, ?, ?)  -- vybraná zařízení
```

Dva intervaly A a B se překrývají právě tehdy, když A začne dřív, než B
skončí, **a zároveň** A skončí později, než B začne. Ostré nerovnosti (`<`, `>`)
zajišťují, že navazující termíny kolizí nejsou:

| Stará rezervace | Nová | `stara.zacatek < nova.konec` | `stara.konec > nova.zacatek` | Kolize? |
|---|---|---|---|---|
| 8:50–9:40 | 9:40–10:30 | 8:50 < 10:30 ano | 9:40 > 9:40 **ne** | ne |
| 8:50–9:40 | 8:00–8:50 | 8:50 < 8:50 **ne** | | ne |
| 8:50–9:40 | 9:00–10:00 | ano | 9:40 > 9:00 ano | **ano** |
| 8:50–9:40 | 8:00–11:00 (obaluje) | ano | ano | **ano** |

Kdyby tam bylo `<=`, rezervace končící v 9:40 by blokovala tu, která v 9:40
začíná. JOINy na `zarizeni` a `uzivatel` jsou tam proto, aby hláška mohla říct
„TAB-001 je obsazený rezervací č. 17: Lucie Krátká, 6.C, so 31. 10. 8:50–9:40“.

Stejný základ bez `IN` používá přehled (`obsazeniVTerminu`): vrátí obsazení
všech zařízení a PHP je seskupí podle id zařízení.

### Seznam rezervací (`seznamRezervaci`)

```sql
SELECT r.*, u.jmeno, u.prijmeni, zu.jmeno AS zrusil_jmeno, zu.prijmeni AS zrusil_prijmeni,
       GROUP_CONCAT(z.inventarni_cislo ORDER BY z.inventarni_cislo SEPARATOR ', ') AS zarizeni,
       COUNT(z.id) AS pocet_zarizeni
FROM rezervace r
JOIN uzivatel u ON u.id = r.uzivatel_id
LEFT JOIN uzivatel zu ON zu.id = r.zrusil_id
LEFT JOIN rezervace_zarizeni rz ON rz.rezervace_id = r.id
LEFT JOIN zarizeni z ON z.id = rz.zarizeni_id
WHERE ...            -- podle filtru
GROUP BY r.id
ORDER BY r.zacatek ASC|DESC, r.id
```

- `uzivatel` je připojený dvakrát pod různými aliasy: jednou jako autor (`u`),
  jednou jako rušitel (`zu`).
- `LEFT JOIN` u rušitele, protože nezrušená rezervace žádného nemá; obyčejný
  JOIN by ji z výsledku vyřadil.
- `GROUP BY r.id` + `GROUP_CONCAT` udělá z několika řádků (jeden za každé
  zařízení) jeden řádek s textem „TAB-001, TAB-002“.
- Podmínky WHERE a směr řazení se skládají jen z pevných kousků textu v kódu
  podle hodnoty filtru ze seznamu `OBDOBI_REZERVACI`. Hodnoty (id učitele, čas)
  jdou jako parametry `?`.

### Zrušení (`zrusRezervaci`)

```sql
UPDATE rezervace
SET zruseno_v = ?, zrusil_id = ?
WHERE id = ?
  AND zruseno_v IS NULL           -- ještě nezrušená
  AND zacatek > ?                 -- ještě nezačala
  AND (uzivatel_id = ? OR ? = 1)  -- je moje, nebo jsem správce
```

Oprávnění je přímo v podmínce. I kdyby stránka kontrolu vynechala, učitel
změnou `id` ve formuláři nezruší cizí rezervaci: UPDATE nenajde žádný řádek a
`rowCount()` vrátí 0. Stránka `rezervace-zrusit.php` navíc předem načte
rezervaci a vrátí 404 (neexistuje) nebo 403 (cizí), aby uživatel dostal
srozumitelnou odpověď.

### Dotčené rezervace při změně stavu (`dotceneRezervace`)

```sql
SELECT r.id, r.zacatek, ..., 
       (SELECT COUNT(*) FROM rezervace_zarizeni x WHERE x.rezervace_id = r.id) AS pocet_zarizeni
FROM rezervace_zarizeni rz
JOIN rezervace r ON r.id = rz.rezervace_id
JOIN uzivatel u ON u.id = r.uzivatel_id
WHERE rz.zarizeni_id = ? AND r.zruseno_v IS NULL AND r.zacatek > ?
```

Poddotaz spočítá, kolik zařízení rezervace má. Podle toho se rozhodne: když je
zařízení jediné, rezervace se zruší (vazba zůstane kvůli historii); když jich je
víc, smaže se jen řádek z vazební tabulky a rezervace platí dál se zbylými.

## 5. Transakce a zámky

**Transakce** je skupina příkazů, která proběhne celá, nebo vůbec
(`beginTransaction()` … `commit()`, při chybě `rollBack()`). Vytvoření
rezervace zapisuje do dvou tabulek: kdyby se vložil řádek do `rezervace` a pak
selhal INSERT do vazby, zůstala by rezervace bez zařízení.

**Problém souběhu:** dva učitelé ve stejné vteřině rezervují TAB-005 na stejný
čas. Oba zkontrolují kolize, oba nic nenajdou (ten druhý ještě není uložený),
oba uloží. Vznikne dvojitá rezervace.

**Řešení v `vytvorRezervaci()`:**

```sql
SELECT id, inventarni_cislo, nazev, stav FROM zarizeni WHERE id IN (...) FOR UPDATE
```

`FOR UPDATE` zamkne řádky vybraných zařízení do konce transakce. Druhý učitel
na tomto SELECTu čeká, dokud první neudělá COMMIT. Pak teprve pokračuje, jeho
kontrola kolizí (také `FOR UPDATE`, tedy čte vždy nejnovější data) už první
rezervaci vidí a odmítne ji. Rezervace různých zařízení se navzájem neblokují.

Stejný zámek používá `zmenStavZarizeni()`: když správce posílá tablet do opravy
a učitel ho zrovna rezervuje, jeden počká na druhého. Buď rezervace vznikne
dřív a změna stavu ji uvidí mezi dotčenými, nebo se stav změní dřív a rezervace
se odmítne, protože zařízení už není v provozu.

Pořadí kontrol v `vytvorRezervaci()`:
1. zamknout vybraná zařízení,
2. všechna existují? (podvržené id 999 se nenajde),
3. všechna jsou `v_provozu`? (podvržené zařízení v opravě),
4. žádná kolize?,
5. INSERT rezervace, `lastId()`, INSERT vazeb, COMMIT.

Když cokoli neprojde, ROLLBACK a vrátí se seznam chyb.

## 6. Čas a časová pásma

MariaDB v Dockeru běží v UTC, PHP má v `bootstrap.php` nastavené
`Europe/Prague`. `NOW()` v SQL by vrátilo čas o hodinu (v létě o dvě) jiný, a
kontrola „termín není v minulosti“ by se rozcházela. Proto:

- „teď“ počítá jen PHP: funkce `ted()`,
- do dotazů se předává jako parametr: `sqlCas(ted())` → `'2026-10-29 12:00:00'`,
- sloupce DATETIME pásmo neukládají, ukládá se „nástěnný“ čas jako text
  data, takže se ukládá a čte česky,
- `db()` v bootstrapu po připojení nastaví `SET time_zone` na posun PHP,
  aby i výchozí hodnoty `CURRENT_TIMESTAMP` (sloupec `upraveno`) byly
  v českém čase.

## 7. Soubory a funkce v src/ a config/

### `config/bootstrap.php`

| Funkce | Co dělá |
|---|---|
| (při načtení) | načte všechny soubory z `src/`, nastaví zobrazování chyb, pásmo `Europe/Prague`, spustí session s bezpečnými volbami |
| `config($klic, $vychozi)` | vrátí položku z `config.php` (když chybí, ze vzoru `config.example.php`); soubor se čte jen jednou díky `static` |
| `db()` | vrátí jedno sdílené připojení `Database`; připojí se až při prvním volání, nastaví časové pásmo spojení |

### `src/Database.php` (z kostry, beze změny)

| Metoda | Co dělá |
|---|---|
| `run($sql, $params)` | připraví dotaz (`prepare`), naváže parametry podle typu (`bindValue`), spustí; vrací `PDOStatement` |
| `all()`, `one()` | všechny řádky / první řádek nebo null |
| `lastId()` | id posledního INSERT |
| `pdo()` | přímý přístup k PDO kvůli transakcím |

Nastavení PDO: výjimky při chybě, výsledky jako asociativní pole, a hlavně
`ATTR_EMULATE_PREPARES => false`, takže připravené dotazy dělá opravdu databáze.

### `src/helpers.php`

| Funkce | Co dělá |
|---|---|
| `e($hodnota)` | `htmlspecialchars` s ENT_QUOTES; ochrana proti XSS při výpisu |
| `redirect($url)` | hlavička Location a `exit` |
| `input($pole, $klic)` | bezpečně přečte jednu textovou hodnotu, ořízne mezery; pole vrátí jako výchozí hodnotu |
| `flash($typ, $text)` / `vyberFlash()` | uloží zprávu do session / přečte a smaže ji (aby se neukázala dvakrát) |
| `jePost()` | je metoda POST? |
| `ted()`, `sqlCas()`, `formularCas()` | aktuální čas, převod na tvar pro DATETIME a pro `<input type="datetime-local">` |
| `denVTydnu()`, `formatDatum()`, `formatTermin()` | český zápis: „so 31. 10. 2026 8:50–9:40“ (u stejného dne se datum neopakuje) |
| `celeJmeno($radek, $predpona)` | „Jméno Příjmení“; předpona `zrusil_` pro rušitele |
| `stranka($sablona, $data, $kod)` | nastaví stavový kód, doplní přihlášeného uživatele a zprávy, `extract()` udělá z pole proměnné, vloží hlavičku, šablonu a patičku, skončí |
| `chyba($kod, $zprava)` | chybová stránka 400/403/404/405 |

### `src/auth.php`

| Funkce | Co dělá |
|---|---|
| `prihlas($email, $heslo)` | najde **aktivní** účet podle e-mailu, `password_verify`; případně přepočítá zastaralý hash (`password_needs_rehash`); `session_regenerate_id(true)`; do session uloží jen id |
| `odhlas()` | vyprázdní session a vygeneruje nové id (staré přestane platit); session běží dál kvůli zprávě „Byli jste odhlášeni“ |
| `uzivatel()` | přihlášený uživatel z databáze, nebo null; pamatuje si výsledek v rámci požadavku; deaktivovaný účet tím okamžitě ztratí přihlášení |
| `jeSpravce($u)` | role = spravce? |
| `vyzadujPrihlaseni()` | nepřihlášeného přesměruje na přihlášení |
| `vyzadujSpravce()` | učiteli vrátí 403 |

Role se čte při každém požadavku z databáze, ne ze session. Když správce
deaktivuje účet, učitel je odhlášený hned při dalším kliknutí.

### `src/csrf.php`

| Funkce | Co dělá |
|---|---|
| `csrfToken()` | náhodný token (`random_bytes(32)`) uložený v session |
| `csrfPole()` | `<input type="hidden" name="csrf" ...>` do formuláře |
| `overCsrf()` | porovná token z POST s tokenem v session přes `hash_equals` (konstantní čas); při neshodě 403 |

### `src/validace.php`

| Funkce | Co dělá |
|---|---|
| `parsujTermin($text)` | převede `2026-11-04T08:50` na `DateTimeImmutable`; neexistující datum (31. 2.) odmítne díky kontrole `getLastErrors()` |
| `overTermin($od, $do, $ted)` | chybí? v minulosti? konec ≤ začátek? delší než `max_delka_hodin`? víc než `max_dni_dopredu`? |
| `popisDelky($hodin)` | 168 → „7 dní“ |
| `overEmail()`, `delkaMezi()` | e-mail přes `filter_var`; délka ve znacích přes `mb_strlen` (čeština má víc bajtů na znak) |
| `seznamId($pole)` | z `zarizeni[]` nechá jen kladná celá čísla bez opakování, přečíslovaná od 0 (nutné pro poziční `?`) |
| `ciselneId($zdroj)` | id z adresy nebo formuláře, jen když obsahuje samé číslice |

### `src/zarizeni.php`

| Funkce / konstanta | Co dělá |
|---|---|
| `STAVY_ZARIZENI` | povolené stavy a jejich české názvy; slouží i jako seznam pro kontrolu vstupu |
| `nazevStavu()` | `v_oprave` → „v opravě“ |
| `seznamZarizeni($stavy)` | všechna zařízení nebo jen v zadaných stavech |
| `najdiZarizeni($id)` | jedno zařízení |
| `overZarizeni($data, $id)` | formát inventárního čísla (regulární výraz), unikátnost (kromě sebe sama při úpravě), délky |
| `ulozZarizeni($id, $data)` | INSERT (nové, vždy v provozu) nebo UPDATE; stav se tady nemění |
| `dotceneRezervace($id, $ted)` | budoucí platné rezervace se zařízením + počet jejich zařízení |
| `zmenStavZarizeni($id, $stav, $spravce, $ted)` | transakce: zámek, změna stavu, úprava dotčených rezervací; vrací počty odebraných a zrušených |

### `src/rezervace.php`

| Funkce / konstanta | Co dělá |
|---|---|
| `SQL_OBSAZENI` | společný základ dotazu na překryv termínu (viz kapitola 4) |
| `najdiKolize($ids, $od, $do, $zamknout)` | kolize vybraných zařízení |
| `obsazeniVTerminu($od, $do)` | obsazenost všech zařízení pro přehled, seskupená podle id |
| `popisKolize($k)` | srozumitelná hláška s číslem rezervace, učitelem, třídou a termínem |
| `overRezervaci($vstup, $ted)` | validace celého formuláře, vrací `[$data, $chyby]` |
| `vytvorRezervaci($uzivatel, $data)` | transakce s `FOR UPDATE` (kapitola 5) |
| `najdiRezervaci($id)` | jedna rezervace |
| `lzeZrusit($r, $u, $ted)` | vlastní nebo správce, nezrušená, nezačatá; podle toho se ukazuje tlačítko Zrušit |
| `zrusRezervaci($id, $u, $ted)` | UPDATE s oprávněním ve WHERE |
| `OBDOBI_REZERVACI` | povolené hodnoty filtru |
| `seznamRezervaci($uzivatel, $obdobi, $kdo, $ted)` | výpis s filtrem; ke každému řádku doplní `stav` a `lze_zrusit` |
| `stavRezervace($r, $ted)` | zrušená / budoucí / probíhá / proběhla |

### `src/uzivatele.php`

| Funkce | Co dělá |
|---|---|
| `seznamUzivatelu()` | všichni uživatelé s počtem platných rezervací (poddotaz), správci první |
| `vyberUzivatelu()` | id → jméno pro filtr |
| `overNovehoUcitele($data)` | jméno, příjmení, platný a nepoužitý e-mail, heslo aspoň 8 znaků |
| `vytvorUcitele($data)` | INSERT s `password_hash()`, role vždy `ucitel` |
| `nastavAktivni($id, $aktivni)` | (de)aktivace; jen účtů s rolí učitel, aby se správce nezamkl |

## 8. Stránky v public/

| Stránka | Kdo | GET | POST |
|---|---|---|---|
| `index.php` | všichni | přesměruje na přehled nebo přihlášení | |
| `prihlaseni.php` | nepřihlášený | formulář | ověří údaje, PRG na přehled; chyba 422 s jednou společnou hláškou |
| `odhlaseni.php` | přihlášený | 405 | odhlásí, PRG na přihlášení |
| `prehled.php` | učitel, správce | termín z adresy (`?od=&do=`), výchozí nejbližší celá hodina; tabulka zařízení s volnem a kdo má obsazená; zaškrtnutá volná jdou rovnou do nové rezervace | |
| `rezervace-nova.php` | učitel, správce | formulář předvyplněný z přehledu | validace, transakce, PRG na Moje rezervace; chyby 422 |
| `moje-rezervace.php` | učitel, správce | vlastní rezervace s filtrem období | |
| `rezervace-zrusit.php` | učitel (svou), správce (kteroukoli) | 405 | 404/403 podle záznamu; zruší; návrat jen na stránku z pevného seznamu |
| `sprava-rezervace.php` | správce | všechny rezervace, filtr období a učitele | |
| `sprava-zarizeni.php` | správce | všechna zařízení s počty podle stavu | |
| `zarizeni-upravit.php` | správce | prázdný formulář (nové) nebo `?id=` (úprava) | uložení, PRG; chyby 422 |
| `zarizeni-stav.php` | správce | výběr nového stavu | bez `potvrzeno`: když jsou dotčené rezervace, ukáže je a čeká; s `potvrzeno=1` provede změnu, PRG |
| `sprava-ucitelu.php` | správce | seznam účtů a formulář | `akce=novy` založí účet, `akce=aktivni` (de)aktivuje |

Stránky správce mají předponu `sprava-` (nebo `zarizeni-`) místo podsložky,
takže relativní cesty k `css/style.css` jsou všude stejné.

## 9. Šablony v templates/

- `casti/hlavicka.php`: `<head>`, záhlaví, vloží `navigace.php` a `zpravy.php`, otevře `<main>`.
- `casti/navigace.php`: menu podle role (správce má navíc tři položky), zvýraznění aktuální stránky (`aria-current`), odhlášení jako formulář POST.
- `casti/zpravy.php`: flash zprávy a seznam chyb celého formuláře (kolize).
- `casti/chyba-pole.php`: chyba pod jedním polem formuláře.
- `casti/paticka.php`: uzavře `<main>` a stránku.
- Stránkové šablony: `prihlaseni`, `prehled`, `rezervace-formular`,
  `rezervace-seznam` (sdílí ji Moje rezervace i výpis pro správce, který má
  navíc sloupec Učitel), `zarizeni-seznam`, `zarizeni-formular`,
  `zarizeni-stav` (oba kroky), `ucitele`, `chyba`.

Šablony dostanou proměnné od funkce `stranka()`. Volají jen pomocné funkce pro
výpis (`e()`, `formatTermin()`, `csrfPole()`, `nazevStavu()`), nikdy dotazy.

CSS je vlastní, responzivní (mobil je výchozí, širší rozvržení přidávají media
queries), barvy v CSS proměnných. JavaScript (`js/app.js`) jen pomáhá: nastaví
minimum v kalendáři, předvyplní konec o 45 minut po začátku, „vybrat vše“ a
potvrzovací okno před zrušením. Bez JavaScriptu aplikace funguje stejně a
všechno se kontroluje na serveru.

## 10. Bezpečnost

| Hrozba | Ochrana | Kde |
|---|---|---|
| **SQL injection** | výhradně připravené dotazy s parametry `?`, emulace vypnutá; do textu dotazu se vkládají jen otazníky a pevné kousky SQL z kódu | `Database::run()`, všechny funkce v `src/` |
| **XSS** | každý výstup přes `e()`, i data z databáze | všechny šablony |
| **CSRF** | token v každém POST formuláři, `hash_equals`; cookie `SameSite=Lax` | `csrf.php`, `bootstrap.php` |
| **Hesla** | `password_hash` / `password_verify`, v DB jen hash | `auth.php`, `uzivatele.php` |
| **Krádež session** | cookie `HttpOnly` (nečte ji JavaScript), `use_strict_mode` (PHP nepřijme cizí id), `session_regenerate_id(true)` po přihlášení i odhlášení (session fixation) | `bootstrap.php`, `auth.php` |
| **Zjištění existujících e-mailů** | jedna společná hláška při neúspěšném přihlášení | `prihlaseni.php` |
| **Přístup bez oprávnění** | `vyzadujSpravce()` na začátku každé stránky správce (403), skrytý odkaz nestačí | `public/sprava-*.php`, `zarizeni-*.php` |
| **Cizí záznam změnou id (IDOR)** | vlastnictví ověřené z databáze a navíc v podmínce UPDATE | `rezervace-zrusit.php`, `zrusRezervaci()` |
| **Podvržený formulář** | stav zařízení a existence se ověřuje na serveru v transakci | `vytvorRezervaci()` |
| **Open redirect** | adresa návratu jen z pevného seznamu | `rezervace-zrusit.php` |
| **Změna dat odkazem** | akce měnící data jen POST, jinak 405 | `odhlaseni.php`, `rezervace-zrusit.php` |

Ověřeno skriptem s `curl`: přihlášení e-mailem `' OR '1'='1' --` neprojde,
`ucitel=1 OR 1=1` se ignoruje jako neplatné id, `obdobi=vse; DROP TABLE ...`
se nahradí výchozí hodnotou, účel `Robert'); DROP TABLE rezervace;--` se uloží
doslova jako text.

## 11. Ukázková data

| Co | Počet | Proč |
|---|---|---|
| správce | 1 | `spravce@skola.test` |
| učitelé | 8 | jeden neaktivní (`pavel.tichy`): ukázka, že se nepřihlásí a jeho historie zůstává |
| zařízení | 16 | 13 v provozu, 2 v opravě (TAB-014, TAB-015), 1 vyřazené (TAB-016) |
| rezervace | 32 | 14 minulých, 18 budoucích |
| s více zařízeními | 16 | např. celá třída po 10 tabletech |
| zrušené | 2 | č. 13 zrušila sama učitelka, č. 25 správce |
| navazující dvojice | 1 | č. 17 a 18 na TAB-001 pozítří 8:50–9:40 a 9:40–10:30 |
| vyřazené zařízení v minulé rezervaci | 2 | č. 3 a 10, TAB-016 |

**Jak předvést hranici kolize:** na TAB-001 pozítří rezervovat 8:00–8:50
(přijme), 10:30–11:15 (přijme) a 9:00–10:00 (odmítne s výpisem obou kolidujících
rezervací).

## 12. Otázky ke kolokviu

**Proč je učitel i správce v jedné tabulce?**
Zadání to chce a dává to smysl: oba se přihlašují stejně, oba můžou
rezervovat, liší se jen oprávněním. Jedna tabulka znamená jeden přihlašovací
kód a jeden cizí klíč z rezervace.

**Proč vazební tabulka? Nešlo by dát do rezervace sloupec `zarizeni_id`?**
Pak by rezervace měla jen jedno zařízení. Seznam id v jednom sloupci
(„1,2,3“) by porušil první normální formu: nešlo by na něj dát cizí klíč ani
index a hledání kolizí by bylo pomalé a nespolehlivé.

**Jak poznáte kolizi a proč navazující termíny nevadí?**
Podmínka `stara.zacatek < nova.konec AND stara.konec > nova.zacatek` s ostrými
nerovnostmi. Když jedna končí v 9:40 a druhá v 9:40 začíná, `9:40 > 9:40`
neplatí.

**Co když dva učitelé rezervují stejný tablet ve stejnou chvíli?**
Transakce a `SELECT ... FOR UPDATE` na řádcích zařízení. Druhý počká, až první
dokončí, a pak už jeho rezervaci uvidí jako kolizi.

**Formulář nabízí jen zařízení v provozu. Proč to kontrolujete znovu na serveru?**
Požadavek jde poslat i bez formuláře (DevTools, curl). Server proto v transakci
ověří, že všechna zařízení existují a jsou v provozu.

**Jak zabráníte, aby učitel zrušil cizí rezervaci?**
Stránka načte rezervaci z databáze a porovná `uzivatel_id` s přihlášeným (jinak
403). A UPDATE má podmínku `uzivatel_id = ? OR jsem správce`, takže ani při
chybě ve stránce se cizí řádek nezmění.

**Co je SQL injection a jak se mu bráníte?**
Vložení kódu SQL do hodnoty, která se poskládá do dotazu. Používáme připravené
dotazy: text dotazu s `?` a hodnoty jdou do databáze zvlášť, takže hodnota nikdy
nezmění význam dotazu.

**Co je XSS?**
Vložení HTML nebo JavaScriptu do stránky přes data. Každý výstup jde přes
`htmlspecialchars` (funkce `e()`), takže `<script>` se vypíše jako text.

**Co je CSRF a proč odhlášení není odkaz?**
Cizí stránka může prohlížeč přihlášeného uživatele přimět odeslat požadavek na
náš web. Každý POST formulář proto nese tajný token ze session. Odhlášení mění
stav, takže je to POST; odkaz by šlo vložit třeba jako obrázek na cizí web.

**Proč `session_regenerate_id(true)` po přihlášení?**
Proti session fixation: útočník by mohl oběti podstrčit známé id session a po
jejím přihlášení ho použít. Nové id po přihlášení to znemožní.

**Proč se hesla ukládají přes `password_hash` a ne třeba MD5?**
`password_hash` používá bcrypt s náhodnou solí a je záměrně pomalý, takže
hesla nejdou rychle hádat ani porovnat s předpočítanými tabulkami. Stejné heslo
dá pokaždé jiný hash, ověřuje se `password_verify`.

**Proč se zrušená rezervace nemaže?**
Zůstává historie, kdo co měl a kdo zrušil. Kontrola kolizí zrušené ignoruje
podmínkou `zruseno_v IS NULL`.

**Co se stane, když správce pošle tablet do opravy?**
Zobrazí se budoucí rezervace s tímto tabletem a správce potvrdí. Z rezervací
s více tablety se odebere, rezervace, kde byl jediný, se zruší. Proběhne to
v jedné transakci. Probíhající a minulé rezervace se nemění.

**Co dělá `ON DELETE RESTRICT` a `CASCADE`?**
RESTRICT zakáže smazat řádek, na který něco odkazuje (zařízení s historií,
uživatele s rezervacemi). CASCADE smaže s rodičem i odkazující řádky (vazby
smazané rezervace).

**Proč se čas počítá v PHP a ne `NOW()` v SQL?**
Databáze běží v UTC, PHP v českém čase. Aby kontrola „není v minulosti“ seděla,
počítá „teď“ jen PHP a posílá ho jako parametr.

**Co je PRG?**
Post/Redirect/Get: po úspěšném POST se přesměruje, aby obnovení stránky
neodeslalo formulář znovu.

**Proč stavový kód 422 u chybného formuláře?**
Požadavek byl v pořádku, ale data neprošla kontrolou (Unprocessable Content).
Stránka se zobrazí s chybami a vyplněnými hodnotami, nic se neuložilo.

**Proč index na `rezervace_zarizeni(zarizeni_id)`, když je tam primární klíč?**
Primární klíč je `(rezervace_id, zarizeni_id)` a index se dá použít jen zleva.
Hledání podle samotného `zarizeni_id` by ho nevyužilo.
