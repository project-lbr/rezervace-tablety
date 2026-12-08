<?php

/**
 * Vzor konfigurace.
 *
 * Zkopírujte tento soubor jako config.php a upravte hodnoty podle svého
 * počítače. Soubor config.php je uveden v .gitignore, takže se do repozitáře
 * nedostane. Každý, kdo si projekt stáhne, si vytvoří vlastní.
 *
 * Uvedené hodnoty odpovídají kontejnerům z compose.yaml, při spuštění
 * přes Docker není potřeba nic měnit.
 */

declare(strict_types=1);

return [
    'db' => [
        // Název služby databáze v compose.yaml, ne localhost: PHP běží
        // ve vlastním kontejneru a databáze je pro něj jiný počítač.
        'host' => 'db',
        'port' => 3306,
        // Musí se shodovat s db/schema.sql a db/seed.sql
        'name' => 'rezervace_tablety',
        'user' => 'root',
        // MYSQL_ROOT_PASSWORD v compose.yaml
        'pass' => 'root',
        'charset' => 'utf8mb4',
    ],

    // Název aplikace zobrazený v hlavičce stránky
    'app_name' => 'Rezervace tabletů',

    // Pravidla rezervace. Délka se počítá od začátku do konce termínu,
    // 168 hodin je 7 dní. Začátek smí být nejvýše tolik dní od dneška.
    'max_delka_hodin' => 168,
    'max_dni_dopredu' => 90,

    // Při hodnotě true se zobrazují podrobné chybové hlášky.
    // Na veřejném hostingu vždy nastavte na false.
    'debug' => true,
];
