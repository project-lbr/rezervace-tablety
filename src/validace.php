<?php

declare(strict_types=1);

/**
 * Kontrola vstupů z formulářů.
 *
 * Kontrola v HTML (required, type="email", min) je jen pohodlí pro uživatele,
 * požadavek jde odeslat i bez formuláře. Proto se všechno ověřuje znovu tady.
 * Funkce vracejí pole chyb ve tvaru ['nazev_pole' => 'Text chyby'],
 * prázdné pole znamená, že je vše v pořádku.
 */

/**
 * Převede text z formuláře na datum a čas, nebo vrátí null.
 *
 * Přijímá tvar z <input type="datetime-local"> (2026-11-04T08:50) a pro ruční
 * zadání i tvar s mezerou (2026-11-04 08:50). Neexistující datum jako
 * 31. 2. se odmítne, PHP by ho jinak potichu převedlo na 3. 3.
 */
function parsujTermin(string $hodnota): ?DateTimeImmutable
{
    foreach (['!Y-m-d\TH:i', '!Y-m-d\TH:i:s', '!Y-m-d H:i', '!Y-m-d H:i:s'] as $format) {
        $cas = DateTimeImmutable::createFromFormat($format, $hodnota);
        $chyby = DateTimeImmutable::getLastErrors();

        if ($cas !== false && ($chyby === false || ($chyby['warning_count'] === 0 && $chyby['error_count'] === 0))) {
            return $cas;
        }
    }

    return null;
}

/**
 * Kontrola termínu rezervace podle pravidel ze zadání a z konfigurace.
 *
 * - začátek ani konec nesmí chybět a musí to být platné datum
 * - začátek nesmí být v minulosti
 * - konec musí být později než začátek (stejný čas nestačí)
 * - délka nejvýše max_delka_hodin, začátek nejvýše max_dni_dopredu od dneška
 */
function overTermin(?DateTimeImmutable $zacatek, ?DateTimeImmutable $konec, DateTimeImmutable $ted): array
{
    $chyby = [];

    if ($zacatek === null) {
        $chyby['zacatek'] = 'Zadejte platné datum a čas začátku.';
    }

    if ($konec === null) {
        $chyby['konec'] = 'Zadejte platné datum a čas konce.';
    }

    if ($chyby !== []) {
        return $chyby;
    }

    if ($zacatek < $ted) {
        $chyby['zacatek'] = 'Termín nesmí začínat v minulosti.';
    }

    if ($konec <= $zacatek) {
        $chyby['konec'] = 'Konec musí být později než začátek.';

        return $chyby;
    }

    $maxHodin = (int) config('max_delka_hodin', 168);
    $delkaSekund = $konec->getTimestamp() - $zacatek->getTimestamp();

    if ($delkaSekund > $maxHodin * 3600) {
        $chyby['konec'] = 'Rezervace smí trvat nejvýše ' . popisDelky($maxHodin) . '.';
    }

    $maxDni = (int) config('max_dni_dopredu', 90);
    $nejpozdeji = $ted->setTime(23, 59, 59)->modify('+' . $maxDni . ' days');

    if ($zacatek > $nejpozdeji) {
        $chyby['zacatek'] = 'Rezervovat jde nejvýše ' . $maxDni . ' dní dopředu, tedy se začátkem do '
            . formatDatum($nejpozdeji, false) . '.';
    }

    return $chyby;
}

/** Limit v hodinách srozumitelně: 168 → „7 dní“, 4 → „4 hodiny“. */
function popisDelky(int $hodin): string
{
    if ($hodin % 24 === 0) {
        $dni = intdiv($hodin, 24);

        return $dni . ' ' . ($dni === 1 ? 'den' : ($dni <= 4 ? 'dny' : 'dní'));
    }

    return $hodin . ' ' . ($hodin === 1 ? 'hodinu' : ($hodin <= 4 ? 'hodiny' : 'hodin'));
}

/** Platná e-mailová adresa? */
function overEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Délka textu ve znacích (ne v bajtech, čeština má víc bajtů na znak). */
function delkaMezi(string $text, int $min, int $max): bool
{
    $delka = mb_strlen($text, 'UTF-8');

    return $delka >= $min && $delka <= $max;
}

/**
 * Seznam id z pole formuláře (name="zarizeni[]").
 *
 * Vrátí jen kladná celá čísla, bez opakování a číslovaná od nuly, takže se
 * dají rovnou předat do dotazu s IN (...). Cokoli jiného tiše zahodí.
 */
function seznamId(mixed $hodnota): array
{
    if (!is_array($hodnota)) {
        return [];
    }

    $ids = [];

    foreach ($hodnota as $polozka) {
        if (is_string($polozka) && ctype_digit($polozka) && (int) $polozka > 0) {
            $ids[(int) $polozka] = (int) $polozka;
        }
    }

    return array_values($ids);
}

/** Id z adresy nebo formuláře (?id=5), nebo null, když tam není číslo. */
function ciselneId(array $zdroj, string $klic = 'id'): ?int
{
    $hodnota = input($zdroj, $klic);

    return ctype_digit($hodnota) && (int) $hodnota > 0 ? (int) $hodnota : null;
}
