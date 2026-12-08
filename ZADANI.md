# Semestrální projekt: Rezervační systém na tablety

Naprogramujte webovou aplikaci, ve které si učitelé rezervují školní tablety (dále zařízení). O aplikaci se stará správce ICT (dále správce), běžným uživatelem je učitel. Žáci do systému nevstupují.

**Používejte jen smyšlená data.** Nepoužívejte jména, kontakty ani inventární čísla skutečných osob a zařízení. Aplikaci odevzdáte naplněnou ukázkovými daty: nejméně 15 zařízení, 8 učitelů a k nim účet správce, dále 30 rezervací, z toho část minulých a část budoucích. Alespoň pět rezervací obsahuje více zařízení, alespoň jedno zařízení je v opravě a alespoň jedno vyřazené. Pokud zrušené rezervace nemažete, ale jen označujete, je mezi ukázkovými daty i alespoň jedna zrušená.

Projekt navazuje na tematický celek Informační systémy z RVP ZV. Systém, který postavíte, budou vaši budoucí žáci navrhovat na papíře.

## Co musí aplikace umět

### Učitel po přihlášení

- zobrazí si přehled zařízení s informací, zda jsou v zadaném termínu volná
- vytvoří rezervaci: vybere jedno nebo více zařízení, zadá začátek a konec termínu (datum a čas, vyučovací hodiny modelovat nemusíte), třídu (text, například 7.B) a účel
- zobrazí si seznam svých rezervací a budoucí rezervaci může zrušit

### Správce po přihlášení

- zakládá a upravuje zařízení a mění jejich stav (v provozu, v opravě, vyřazené); vyřazením se záznam nemaže, historie rezervací zůstává
- vidí a ruší rezervace všech učitelů
- zakládá účty učitelů

### Systém sám

- odmítne rezervaci zařízení, které je v daném termínu už obsazené, a srozumitelně sdělí, které zařízení a s jakou rezervací koliduje
- navazující termíny za kolizi nepovažuje: jedna rezervace může končit v 9:40 a další v 9:40 začínat
- nenabízí k rezervaci zařízení označené jako vyřazené nebo v opravě a nepřijme je ani v podvrženém požadavku
- odmítne termín v minulosti a termín, jehož konec není později než začátek

### Co zadání nechává na vás

Rozhodněte sami a rozhodnutí popište v `README.md`: co se stane s budoucími rezervacemi zařízení, které správce vyřadí nebo pošle do opravy, zda se zrušená rezervace maže, nebo jen označí, zda může rezervovat i správce a jak dlouhá smí rezervace být.

## Datový model

Povinné minimum: **zařízení**, **učitel**, **rezervace**. Rezervace patří jednomu učiteli, ale může obsahovat více zařízení, takže mezi rezervací a zařízením vzniká vztah M:N. Správce nemá vlastní tabulku, je to uživatel s rolí správce ve stejné tabulce jako učitelé. Další atributy a tabulky i jejich názvy jsou na vás.

Registrace v aplikaci není. Účet správce a ukázkové účty učitelů vznikají v `db/seed.sql`, další účty učitelů zakládá v aplikaci správce.

## Technické požadavky

- sémantické HTML a vlastní CSS bez CSS frameworků a hotových šablon (Bootstrap, Tailwind a podobně), responzivní
- PHP 8.1 nebo novější, oddělená logika a šablona, opakující se části stránky v samostatných souborech
- MySQL přes PDO, výhradně připravené dotazy
- veškerý výstup ošetřený proti XSS
- hesla ukládaná přes `password_hash` a ověřovaná přes `password_verify`, přihlášení e-mailem a heslem, stav přihlášení v session, odhlášení
- kontrola oprávnění na serveru u každé akce, skrýt odkaz nestačí; kontroluje se role i vlastnictví záznamu, učitel nezruší cizí rezervaci ani změnou `id` v požadavku
- akce, které mění data (vytvoření, úprava, zrušení, odhlášení), jen formulářem odeslaným metodou POST, ne odkazem s parametrem v adrese; ochrana formulářů CSRF tokenem je dobrovolné rozšíření
- validace vstupů vždy na serveru; kontrola v HTML nebo v JavaScriptu je jen pohodlí pro uživatele
- přístupové údaje k databázi v `config/config.php`, který je v `.gitignore`; vzor pro ostatní udržujte v `config/config.example.php`

## Co odevzdáte

Odkaz na veřejný repozitář na GitHubu, který obsahuje:

- zdrojový kód aplikace
- `db/schema.sql` a `db/seed.sql`
- `config/config.example.php` odpovídající skutečné struktuře konfigurace
- vyplněné `README.md` včetně přihlašovacích údajů ke dvěma ukázkovým účtům (správce a učitel)
- `docs/schema.png`: schéma databáze s entitami, atributy a vztahy

Projekt je individuální. Stačí, když aplikace běží lokálně podle vašeho `README.md`, hosting se nevyžaduje.

Termín: 18. 12. 2026 do 23:59. Odkaz na repozitář pošlete e-mailem na adresu stepan.kudlacek01@upol.cz.

Projekt, který nejde spustit podle `README.md` nebo nesplňuje požadavky výše, se vrací k přepracování.

## Kolokvium

Předmět je zakončen kolokviem, které proběhne v lednu 2027. Termín bude upřesněn. Svou aplikaci na něm představíte a odpovíte na dotazy k tomu, jak funguje a proč jste ji navrhli právě takto. Můžete si k tomu připravit prezentaci. Aplikaci odevzdáváte předem, živá ukázka proto na kolokviu není nutná.

## Použití AI

Použití AI je povoleno bez omezení. Podmínkou je, že rozumíte tomu, co odevzdáváte. V `README.md` k tomu vyplňte krátkou sekci.

## Co je v této kostře připraveno

| Soubor | K čemu slouží |
|---|---|
| `public/index.php` | kontrola prostředí, po ověření přepište vlastní aplikací |
| `public/hash.php` | pomocná stránka, spočítá hash hesla pro `db/seed.sql`; před odevzdáním ji smažte |
| `public/css/style.css` | styl kontrolní stránky, nahraďte vlastním |
| `config/config.example.php` | vzor konfigurace, patří do repozitáře |
| `config/config.php` | vaše lokální konfigurace, do repozitáře se neukládá |
| `config/bootstrap.php` | načtení konfigurace, nastavení časového pásma, spuštění session a připojení k databázi |
| `src/Database.php` | připojení přes PDO a připravené dotazy |
| `src/helpers.php` | funkce `e()` pro escapování, `redirect()`, `input()` |
| `db/schema.sql` | sem zapište strukturu databáze |
| `db/seed.sql` | sem zapište ukázková data |
| `templates/`, `docs/` | složky pro šablony a dokumentaci, uvnitř je popis, co do nich patří |
| `README.md` | osnova, kterou vyplníte |
| `.gitignore` | seznam souborů, které se do repozitáře neukládají |

Kostru můžete libovolně upravit nebo nahradit vlastním řešením. Slouží k tomu, abyste nezačínali s prázdnou složkou, ne jako závazná architektura. Závazné jsou jen názvy a umístění souborů z části Co odevzdáte.
