<?php

declare(strict_types=1);

/**
 * Ochrana formulářů proti CSRF.
 *
 * Cizí web může prohlížeč přihlášeného uživatele přimět, aby odeslal formulář
 * na náš web (třeba „zrušit rezervaci č. 5“). Proto každý formulář odesílaný
 * metodou POST nese tajný token, který zná jen naše session. Požadavek bez
 * správného tokenu se odmítne.
 *
 * Ve formuláři:      <?= csrfPole() ?>
 * Na začátku POST:   overCsrf();
 */

/** Token této session. Vznikne při prvním použití. */
function csrfToken(): string
{
    if (!isset($_SESSION['csrf']) || !is_string($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['csrf'];
}

/** Skryté pole s tokenem pro vložení do formuláře. */
function csrfPole(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfToken()) . '">';
}

/**
 * Ověří token z odeslaného formuláře. Při neshodě skončí chybou 403.
 *
 * hash_equals() porovnává v konstantním čase, takže token nejde uhodnout
 * po znacích podle toho, jak dlouho porovnání trvalo.
 */
function overCsrf(): void
{
    $token = $_POST['csrf'] ?? '';

    if (!is_string($token) || !hash_equals(csrfToken(), $token)) {
        chyba(403, 'Platnost formuláře vypršela nebo byl odeslán odjinud. Načtěte stránku znovu a odešlete ho ještě jednou.');
    }
}
