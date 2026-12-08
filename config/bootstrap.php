<?php

declare(strict_types=1);

/**
 * Společný start aplikace.
 *
 * Načte třídy, přečte konfiguraci, nastaví časové pásmo, spustí session a připraví
 * připojení k databázi. Vložte ho na začátek každé stránky, dřív než stránka
 * cokoli vypíše:
 *
 *   require_once __DIR__ . '/../config/bootstrap.php';
 */

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/helpers.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/csrf.php';
require_once __DIR__ . '/../src/validace.php';
require_once __DIR__ . '/../src/zarizeni.php';
require_once __DIR__ . '/../src/rezervace.php';
require_once __DIR__ . '/../src/uzivatele.php';

/**
 * Pokud config.php chybí, použije se vzorový soubor. Aplikace tak naběhne
 * i na čerstvě naklonovaném projektu, kontrolní stránka ale na chybějící
 * soubor upozorní.
 */
define('CONFIG_JE_VZOR', !is_readable(__DIR__ . '/config.php'));

/**
 * Vrátí položku konfigurace.
 *
 *   config('app_name');
 *   config('db')['name'];
 */
function config(string $key, mixed $default = null): mixed
{
    static $config = null;

    if ($config === null) {
        $soubor = CONFIG_JE_VZOR ? 'config.example.php' : 'config.php';
        $config = require __DIR__ . '/' . $soubor;

        if (!is_array($config)) {
            throw new RuntimeException("Soubor config/{$soubor} musí končit příkazem return [...];");
        }
    }

    return $config[$key] ?? $default;
}

// Během vývoje chceme vidět chyby, na veřejném hostingu ne
if (config('debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

// Bez tohoto nastavení se PHP řídí souborem php.ini a může počítat v jiném pásmu
// (často UTC) než databáze. Kontrola „termín není v minulosti“ by se pak rozcházela
// o hodinu až dvě.
date_default_timezone_set('Europe/Prague');

// Session slouží k přihlášení. Je spuštěná tady, na stránkách už session_start()
// nevolejte. Cookie nejde číst JavaScriptem (httponly), neposílá se s formuláři
// odeslanými metodou POST z cizích webů (samesite) a PHP nepřijme identifikátor session,
// který samo nevytvořilo (use_strict_mode). Název cookie je odvozený od složky
// projektu, aby se na jednom počítači nepletla přihlášení do různých projektů.
// Po úspěšném přihlášení vždy zavolejte session_regenerate_id(true).
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'name' => 'rezervace_' . substr(md5(__DIR__), 0, 8),
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}

/**
 * Připojení k databázi.
 *
 * Spojení se navazuje až při prvním volání této funkce, aby se stránky,
 * které databázi nepotřebují, zbytečně nepřipojovaly.
 */
function db(): Database
{
    static $db = null;

    if ($db === null) {
        $dbConfig = config('db', []);

        $db = new Database(
            $dbConfig['host'] ?? 'localhost',
            $dbConfig['name'] ?? 'rezervace',
            $dbConfig['user'] ?? 'root',
            $dbConfig['pass'] ?? '',
            $dbConfig['charset'] ?? 'utf8mb4',
            (int) ($dbConfig['port'] ?? 3306)
        );

        // Databáze v Dockeru běží v UTC. Spojení se přepne na posun PHP
        // (+01:00 nebo +02:00), aby výchozí hodnoty CURRENT_TIMESTAMP
        // odpovídaly českému času. „Teď“ se do dotazů stejně předává z PHP.
        $db->run('SET time_zone = ?', [date('P')]);
    }

    return $db;
}
