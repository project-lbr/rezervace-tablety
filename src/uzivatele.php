<?php

declare(strict_types=1);

/**
 * Účty uživatelů. Registrace v aplikaci není, účty učitelů zakládá správce.
 * Účet se nemaže (má historii rezervací), jen se deaktivuje.
 */

/** Všichni uživatelé s počtem jejich platných rezervací, správci první. */
function seznamUzivatelu(): array
{
    return db()->all(
        "SELECT u.id, u.jmeno, u.prijmeni, u.email, u.role, u.aktivni, u.vytvoreno,
                (SELECT COUNT(*) FROM rezervace r WHERE r.uzivatel_id = u.id AND r.zruseno_v IS NULL) AS pocet_rezervaci
         FROM uzivatel u
         ORDER BY u.role = 'spravce' DESC, u.prijmeni, u.jmeno"
    );
}

/** Uživatelé pro výběr ve filtru (id => celé jméno). */
function vyberUzivatelu(): array
{
    $vyber = [];

    foreach (db()->all('SELECT id, jmeno, prijmeni FROM uzivatel ORDER BY prijmeni, jmeno') as $u) {
        $vyber[(int) $u['id']] = $u['prijmeni'] . ' ' . $u['jmeno'];
    }

    return $vyber;
}

/** Kontrola formuláře nového učitele. */
function overNovehoUcitele(array $data): array
{
    $chyby = [];

    if (!delkaMezi($data['jmeno'], 1, 60)) {
        $chyby['jmeno'] = 'Zadejte jméno (nejvýše 60 znaků).';
    }

    if (!delkaMezi($data['prijmeni'], 1, 60)) {
        $chyby['prijmeni'] = 'Zadejte příjmení (nejvýše 60 znaků).';
    }

    if (!overEmail($data['email']) || !delkaMezi($data['email'], 3, 190)) {
        $chyby['email'] = 'Zadejte platnou e-mailovou adresu.';
    } elseif (db()->one('SELECT id FROM uzivatel WHERE email = ?', [$data['email']]) !== null) {
        $chyby['email'] = 'Účet s tímto e-mailem už existuje.';
    }

    if (!delkaMezi($data['heslo'], 8, 200)) {
        $chyby['heslo'] = 'Heslo musí mít alespoň 8 znaků.';
    }

    return $chyby;
}

/** Založí účet učitele a vrátí jeho id. Heslo se ukládá jen jako hash. */
function vytvorUcitele(array $data): int
{
    db()->run(
        "INSERT INTO uzivatel (jmeno, prijmeni, email, heslo_hash, role, aktivni, vytvoreno)
         VALUES (?, ?, ?, ?, 'ucitel', 1, ?)",
        [$data['jmeno'], $data['prijmeni'], $data['email'], password_hash($data['heslo'], PASSWORD_DEFAULT), sqlCas(ted())]
    );

    return db()->lastId();
}

/**
 * Aktivuje nebo deaktivuje účet učitele. Neaktivní účet se nepřihlásí,
 * jeho rezervace zůstávají. Účty správců se takto měnit nedají, aby se
 * správce nemohl omylem zamknout sám.
 */
function nastavAktivni(int $id, bool $aktivni): bool
{
    return db()->run(
        "UPDATE uzivatel SET aktivni = ? WHERE id = ? AND role = 'ucitel'",
        [$aktivni ? 1 : 0, $id]
    )->rowCount() === 1;
}
