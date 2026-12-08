<?php

declare(strict_types=1);

/**
 * Ošetření hodnoty před vypsáním do HTML.
 *
 * Každou hodnotu, která pochází od uživatele nebo z databáze, pošlete
 * před vypsáním přes tuto funkci. Bez toho může uživatel vložit do stránky
 * vlastní HTML nebo JavaScript (útok XSS).
 *
 * Použití v šabloně:
 *   <td><?= e($zarizeni['nazev']) ?></td>
 *
 * Přijímá i čísla a null, aby šlo bez obav vypsat cokoli z databáze.
 *
 * Funkce stačí pro text mezi značkami a pro hodnoty atributů v uvozovkách.
 * Nestačí pro vkládání do JavaScriptu (onclick, <script>) ani pro adresy
 * v atributu href, které zadal uživatel.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Přesměrování a ukončení skriptu.
 *
 * Po úspěšném zpracování formuláře vždy přesměrujte. Jinak se při obnovení
 * stránky odešle formulář znovu a záznam vznikne dvakrát.
 *
 * - Volejte dřív, než stránka cokoli vypíše, tedy i před vložením hlavičky
 *   ze složky templates. Po začátku výstupu už přesměrovat nejde.
 * - Adresu pište relativně ('rezervace.php', ne '/rezervace.php'). Adresa
 *   s lomítkem na začátku míří do kořene serveru (http://localhost/),
 *   ne do složky projektu v htdocs.
 * - Cíl určujte sami v kódu. Adresu převzatou z $_GET nebo $_POST sem nedávejte,
 *   útočník by přes váš web přesměroval uživatele jinam.
 * - Skript tady končí. Když takto odmítnete nepřihlášeného uživatele,
 *   zbytek stránky se už nevykoná.
 */
function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/**
 * Načtení hodnoty z pole bez varování, když klíč neexistuje.
 *
 *   $nazev = input($_POST, 'nazev');
 *
 * Funguje jen pro jednu textovou hodnotu. Pole z formuláře (name="zarizeni[]")
 * vrátí jako výchozí hodnotu, čtěte ho přímo:
 *
 *   $ids = $_POST['zarizeni'] ?? [];
 *   $ids = is_array($ids) ? $ids : [];
 */
function input(array $source, string $key, string $default = ''): string
{
    $value = $source[$key] ?? $default;

    return is_string($value) ? trim($value) : $default;
}

/**
 * Uložení krátké zprávy, která se zobrazí na další stránce.
 *
 * Po zpracování formuláře se přesměrovává (viz redirect()), proto se zpráva
 * „Rezervace vytvořena“ nemůže vypsat hned. Uloží se do session a vypíše ji
 * až stránka, na kterou se přesměrovalo.
 *
 *   flash('ok', 'Rezervace byla vytvořena.');
 *   redirect('moje-rezervace.php');
 *
 * Typ je 'ok', nebo 'chyba'.
 */
function flash(string $typ, string $text): void
{
    $_SESSION['flash'][] = ['typ' => $typ, 'text' => $text];
}

/** Vrátí uložené zprávy a smaže je, aby se nezobrazily dvakrát. */
function vyberFlash(): array
{
    $zpravy = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);

    return $zpravy;
}

/** Je požadavek odeslaný metodou POST? */
function jePost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Aktuální okamžik podle PHP.
 *
 * Databáze v Dockeru běží v UTC, PHP v Europe/Prague. Funkce NOW() v SQL by
 * proto vracela čas o hodinu až dvě jiný. „Teď“ se proto počítá jen tady
 * a do dotazů se předává jako parametr, viz sqlCas().
 */
function ted(): DateTimeImmutable
{
    return new DateTimeImmutable('now');
}

/** Čas ve tvaru, kterému rozumí sloupec DATETIME. */
function sqlCas(DateTimeInterface $cas): string
{
    return $cas->format('Y-m-d H:i:s');
}

/** Čas ve tvaru pro <input type="datetime-local">. */
function formularCas(?DateTimeInterface $cas): string
{
    return $cas === null ? '' : $cas->format('Y-m-d\TH:i');
}

/** Zkratka dne v týdnu, 0 = neděle jako u date('w'). */
function denVTydnu(DateTimeInterface $cas): string
{
    return ['ne', 'po', 'út', 'st', 'čt', 'pá', 'so'][(int) $cas->format('w')];
}

/**
 * Datum a čas z databáze v českém zápisu: „st 4. 11. 2026 8:50“.
 *
 * Přijímá text ze sloupce DATETIME i objekt DateTime.
 */
function formatDatum(string|DateTimeInterface $cas, bool $sCasem = true): string
{
    if (is_string($cas)) {
        $cas = new DateTimeImmutable($cas);
    }

    $text = denVTydnu($cas) . ' ' . $cas->format('j. n. Y');

    return $sCasem ? $text . ' ' . $cas->format('G:i') : $text;
}

/**
 * Termín od–do. Když začátek i konec připadnou na stejný den, datum se
 * neopakuje: „st 4. 11. 2026 8:50–9:40“.
 */
function formatTermin(string|DateTimeInterface $zacatek, string|DateTimeInterface $konec): string
{
    $od = is_string($zacatek) ? new DateTimeImmutable($zacatek) : $zacatek;
    $do = is_string($konec) ? new DateTimeImmutable($konec) : $konec;

    if ($od->format('Y-m-d') === $do->format('Y-m-d')) {
        return formatDatum($od) . '–' . $do->format('G:i');
    }

    return formatDatum($od) . ' – ' . formatDatum($do);
}

/** Celé jméno uživatele z řádku s položkami jmeno a prijmeni. */
function celeJmeno(array $radek, string $predpona = ''): string
{
    return trim(($radek[$predpona . 'jmeno'] ?? '') . ' ' . ($radek[$predpona . 'prijmeni'] ?? ''));
}

/**
 * Vykreslení celé stránky a ukončení skriptu.
 *
 * Vloží hlavičku s navigací a zprávami, šablonu z templates/ a patičku.
 * Položky pole $data jsou v šabloně dostupné jako proměnné:
 *
 *   stranka('prehled', ['titulek' => 'Přehled', 'zarizeni' => $zarizeni]);
 *   // v templates/prehled.php je k dispozici $titulek a $zarizeni
 *
 * Šablony jen vypisují. Všechno, co potřebují z databáze, jim připraví stránka.
 * Třetím parametrem jde nastavit stavový kód odpovědi, třeba 422, když
 * formulář obsahuje chyby.
 */
function stranka(string $sablona, array $data = [], int $kod = 200): never
{
    http_response_code($kod);

    $data['titulek'] ??= config('app_name', 'Rezervace');
    $data['prihlaseny'] ??= uzivatel();
    $data['zpravy'] = vyberFlash();
    $data['aktualniStranka'] = basename($_SERVER['SCRIPT_NAME'] ?? '');

    extract($data, EXTR_SKIP);

    require __DIR__ . '/../templates/casti/hlavicka.php';
    require __DIR__ . '/../templates/' . $sablona . '.php';
    require __DIR__ . '/../templates/casti/paticka.php';
    exit;
}

/** Chybová stránka (400, 403, 404, 405) a ukončení skriptu. */
function chyba(int $kod, string $zprava): never
{
    $nadpisy = [
        400 => 'Chybný požadavek',
        403 => 'Přístup odepřen',
        404 => 'Nenalezeno',
        405 => 'Nepovolená metoda',
    ];

    stranka('chyba', [
        'titulek' => $nadpisy[$kod] ?? 'Chyba',
        'kod' => $kod,
        'zprava' => $zprava,
    ], $kod);
}
