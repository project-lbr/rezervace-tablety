<?php

declare(strict_types=1);

/**
 * Přihlášení, odhlášení a kontrola oprávnění.
 *
 * Do session se ukládá jen id uživatele. Role a příznak aktivni se při každém
 * požadavku čtou znovu z databáze, takže deaktivace účtu nebo změna role se
 * projeví hned, ne až po odhlášení.
 *
 * Na začátku stránky stačí jeden řádek:
 *   $uzivatel = vyzadujPrihlaseni();   // učitel i správce
 *   $uzivatel = vyzadujSpravce();      // jen správce, ostatním 403
 */

/**
 * Ověří e-mail a heslo a uživatele přihlásí.
 *
 * Vrací false, když účet neexistuje, není aktivní nebo nesedí heslo. Stránka
 * pak vypíše jednu společnou hlášku, aby nešlo zjistit, který e-mail v systému je.
 */
function prihlas(string $email, #[\SensitiveParameter] string $heslo): bool
{
    $radek = db()->one(
        'SELECT id, heslo_hash FROM uzivatel WHERE email = ? AND aktivni = 1',
        [$email]
    );

    if ($radek === null || !password_verify($heslo, $radek['heslo_hash'])) {
        return false;
    }

    // Kdyby se v novější verzi PHP změnil výchozí algoritmus, hash se při
    // přihlášení tiše přepočítá
    if (password_needs_rehash($radek['heslo_hash'], PASSWORD_DEFAULT)) {
        db()->run('UPDATE uzivatel SET heslo_hash = ? WHERE id = ?', [
            password_hash($heslo, PASSWORD_DEFAULT),
            (int) $radek['id'],
        ]);
    }

    // Nové id session zabrání tomu, aby útočník podstrčil oběti vlastní
    // identifikátor a po jejím přihlášení ho použil (session fixation)
    session_regenerate_id(true);
    $_SESSION['uzivatel_id'] = (int) $radek['id'];

    return true;
}

/**
 * Odhlásí uživatele.
 *
 * Data session se smažou a session dostane nové id, staré tím přestane
 * platit. Session samotná běží dál, aby šlo na přihlašovací stránce
 * zobrazit zprávu „Byli jste odhlášeni“.
 */
function odhlas(): void
{
    $_SESSION = [];
    session_regenerate_id(true);
}

/**
 * Přihlášený uživatel, nebo null.
 *
 * Výsledek se v rámci jednoho požadavku pamatuje, databáze se ptá jen jednou.
 * Když byl účet mezitím deaktivován, přihlášení se tímto zruší.
 */
function uzivatel(): ?array
{
    static $nacteno = false;
    static $uzivatel = null;

    if ($nacteno) {
        return $uzivatel;
    }

    $nacteno = true;
    $id = $_SESSION['uzivatel_id'] ?? null;

    if (!is_int($id)) {
        return null;
    }

    $uzivatel = db()->one(
        'SELECT id, jmeno, prijmeni, email, role FROM uzivatel WHERE id = ? AND aktivni = 1',
        [$id]
    );

    if ($uzivatel === null) {
        unset($_SESSION['uzivatel_id']);
    }

    return $uzivatel;
}

/** Je uživatel správce? Bez parametru se ptá na přihlášeného. */
function jeSpravce(?array $uzivatel = null): bool
{
    $uzivatel ??= uzivatel();

    return $uzivatel !== null && $uzivatel['role'] === 'spravce';
}

/** Nepřihlášeného pošle na přihlášení, jinak vrátí přihlášeného uživatele. */
function vyzadujPrihlaseni(): array
{
    $uzivatel = uzivatel();

    if ($uzivatel === null) {
        flash('chyba', 'Nejdřív se přihlaste.');
        redirect('prihlaseni.php');
    }

    return $uzivatel;
}

/**
 * Stránka jen pro správce. Nepřihlášeného pošle na přihlášení, učiteli
 * vrátí chybu 403. Skrýt odkaz v menu nestačí, adresu jde napsat ručně.
 */
function vyzadujSpravce(): array
{
    $uzivatel = vyzadujPrihlaseni();

    if (!jeSpravce($uzivatel)) {
        chyba(403, 'Tato stránka je jen pro správce ICT.');
    }

    return $uzivatel;
}
