<?php

declare(strict_types=1);

/**
 * Rezervace: kontrola kolizí, vytvoření, zrušení a seznamy.
 *
 * Dva termíny se překrývají, když jeden začne dřív, než druhý skončí, a naopak:
 *   stara.zacatek < nova.konec AND stara.konec > nova.zacatek
 * Nerovnosti jsou ostré, takže navazující termíny (jedna rezervace končí
 * v 9:40, další v 9:40 začíná) se nepřekrývají. Zrušené rezervace se
 * do kolizí nepočítají.
 */

/** Společná část dotazu na rezervace zařízení, které zasahují do termínu. */
const SQL_OBSAZENI = 'SELECT rz.zarizeni_id, z.inventarni_cislo, z.nazev,
           r.id AS rezervace_id, r.zacatek, r.konec, r.trida,
           u.jmeno, u.prijmeni
    FROM rezervace_zarizeni rz
    JOIN rezervace r ON r.id = rz.rezervace_id
    JOIN zarizeni z ON z.id = rz.zarizeni_id
    JOIN uzivatel u ON u.id = r.uzivatel_id
    WHERE r.zruseno_v IS NULL
      AND r.zacatek < ?
      AND r.konec > ?';

/**
 * Rezervace vybraných zařízení, které kolidují s termínem od–do.
 *
 * S $zamknout = true se nalezené řádky v transakci zamknou (FOR UPDATE).
 */
function najdiKolize(array $zarizeniIds, DateTimeImmutable $od, DateTimeImmutable $do, bool $zamknout = false): array
{
    if ($zarizeniIds === []) {
        return [];
    }

    $ids = array_values(array_map('intval', $zarizeniIds));
    $otazniky = implode(',', array_fill(0, count($ids), '?'));

    $sql = SQL_OBSAZENI . " AND rz.zarizeni_id IN ($otazniky) ORDER BY z.inventarni_cislo, r.zacatek";

    if ($zamknout) {
        $sql .= ' FOR UPDATE';
    }

    return db()->all($sql, array_merge([sqlCas($do), sqlCas($od)], $ids));
}

/**
 * Obsazenost všech zařízení v termínu od–do pro přehled.
 *
 * Vrací pole [id zařízení => [rezervace, ...]]. Zařízení, které v poli
 * chybí, je v termínu volné.
 */
function obsazeniVTerminu(DateTimeImmutable $od, DateTimeImmutable $do): array
{
    $obsazeni = [];

    foreach (db()->all(SQL_OBSAZENI . ' ORDER BY r.zacatek', [sqlCas($do), sqlCas($od)]) as $radek) {
        $obsazeni[(int) $radek['zarizeni_id']][] = $radek;
    }

    return $obsazeni;
}

/**
 * Srozumitelný popis kolize pro uživatele:
 * „TAB-001 (Tablet 01) je obsazený rezervací č. 17: Lucie Krátká, 6.C, so 31. 10. 2026 8:50–9:40.“
 */
function popisKolize(array $kolize): string
{
    return sprintf(
        '%s (%s) je v tomto termínu obsazený rezervací č. %d: %s, %s, %s.',
        $kolize['inventarni_cislo'],
        $kolize['nazev'],
        (int) $kolize['rezervace_id'],
        celeJmeno($kolize),
        $kolize['trida'],
        formatTermin($kolize['zacatek'], $kolize['konec'])
    );
}

/**
 * Kontrola formuláře nové rezervace.
 *
 * Vrací [$data, $chyby]. V $data jsou hodnoty připravené k uložení
 * (termín jako DateTimeImmutable), v $chyby texty chyb podle polí.
 */
function overRezervaci(array $vstup, DateTimeImmutable $ted): array
{
    $data = [
        'zarizeni' => seznamId($vstup['zarizeni'] ?? []),
        'zacatek' => parsujTermin(input($vstup, 'zacatek')),
        'konec' => parsujTermin(input($vstup, 'konec')),
        'trida' => input($vstup, 'trida'),
        'ucel' => input($vstup, 'ucel'),
    ];

    $chyby = overTermin($data['zacatek'], $data['konec'], $ted);

    if ($data['zarizeni'] === []) {
        $chyby['zarizeni'] = 'Vyberte alespoň jedno zařízení.';
    }

    if (!delkaMezi($data['trida'], 1, 20)) {
        $chyby['trida'] = 'Zadejte třídu nebo skupinu (nejvýše 20 znaků), například 7.B.';
    }

    if (!delkaMezi($data['ucel'], 1, 255)) {
        $chyby['ucel'] = 'Zadejte účel rezervace (nejvýše 255 znaků).';
    }

    return [$data, $chyby];
}

/**
 * Vytvoří rezervaci, pokud jsou všechna zařízení v provozu a volná.
 *
 * Data musí projít overRezervaci(). Vrací ['id' => id nové rezervace]
 * nebo ['chyby' => [text, ...]].
 *
 * Kontrola i zápis běží v jedné transakci. SELECT ... FOR UPDATE zamkne
 * řádky vybraných zařízení, takže když dva učitelé ve stejné vteřině
 * rezervují stejný tablet, druhý počká, až první skončí, a pak už jeho
 * rezervaci uvidí jako kolizi.
 */
function vytvorRezervaci(int $uzivatelId, array $data): array
{
    $ids = $data['zarizeni'];
    $otazniky = implode(',', array_fill(0, count($ids), '?'));
    $pdo = db()->pdo();
    $pdo->beginTransaction();

    try {
        $zarizeni = db()->all(
            "SELECT id, inventarni_cislo, nazev, stav FROM zarizeni WHERE id IN ($otazniky) ORDER BY inventarni_cislo FOR UPDATE",
            $ids
        );

        $chyby = [];

        // Formulář nabízí jen zařízení v provozu, požadavek ale může být podvržený
        if (count($zarizeni) !== count($ids)) {
            $chyby[] = 'Některé z vybraných zařízení neexistuje.';
        }

        foreach ($zarizeni as $z) {
            if ($z['stav'] !== 'v_provozu') {
                $chyby[] = sprintf('%s (%s) je %s a nejde rezervovat.', $z['inventarni_cislo'], $z['nazev'], nazevStavu($z['stav']));
            }
        }

        if ($chyby === []) {
            foreach (najdiKolize($ids, $data['zacatek'], $data['konec'], true) as $kolize) {
                $chyby[] = popisKolize($kolize);
            }
        }

        if ($chyby !== []) {
            $pdo->rollBack();

            return ['chyby' => $chyby];
        }

        db()->run(
            'INSERT INTO rezervace (uzivatel_id, zacatek, konec, trida, ucel, vytvoreno) VALUES (?, ?, ?, ?, ?, ?)',
            [$uzivatelId, sqlCas($data['zacatek']), sqlCas($data['konec']), $data['trida'], $data['ucel'], sqlCas(ted())]
        );
        $id = db()->lastId();

        foreach ($ids as $zarizeniId) {
            db()->run('INSERT INTO rezervace_zarizeni (rezervace_id, zarizeni_id) VALUES (?, ?)', [$id, $zarizeniId]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return ['id' => $id];
}

/** Jedna rezervace podle id (i zrušená), nebo null. */
function najdiRezervaci(int $id): ?array
{
    return db()->one('SELECT * FROM rezervace WHERE id = ?', [$id]);
}

/**
 * Smí uživatel rezervaci zrušit?
 *
 * Učitel jen svou, správce kteroukoli. V obou případech jen platnou
 * rezervaci, která ještě nezačala.
 */
function lzeZrusit(array $rezervace, array $uzivatel, DateTimeImmutable $ted): bool
{
    $smi = jeSpravce($uzivatel) || (int) $rezervace['uzivatel_id'] === (int) $uzivatel['id'];

    return $smi && $rezervace['zruseno_v'] === null && new DateTimeImmutable($rezervace['zacatek']) > $ted;
}

/**
 * Zruší rezervaci (označí čas a kdo rušil, nic nemaže).
 *
 * Podmínky oprávnění jsou přímo ve WHERE, takže i kdyby stránka kontrolu
 * vynechala, cizí, zrušenou ani začatou rezervaci tento příkaz nezmění.
 * Vrací true, když se rezervace opravdu zrušila.
 */
function zrusRezervaci(int $id, array $uzivatel, DateTimeImmutable $ted): bool
{
    $pocet = db()->run(
        'UPDATE rezervace
         SET zruseno_v = ?, zrusil_id = ?
         WHERE id = ?
           AND zruseno_v IS NULL
           AND zacatek > ?
           AND (uzivatel_id = ? OR ? = 1)',
        [sqlCas($ted), (int) $uzivatel['id'], $id, sqlCas($ted), (int) $uzivatel['id'], jeSpravce($uzivatel) ? 1 : 0]
    )->rowCount();

    return $pocet === 1;
}

/** Povolené hodnoty filtru období a jejich popisky. */
const OBDOBI_REZERVACI = [
    'budouci' => 'Budoucí a probíhající',
    'minule' => 'Minulé',
    'vse' => 'Všechny',
];

/**
 * Seznam rezervací pro výpis.
 *
 * $uzivatelId omezí výpis na jednoho uživatele (moje rezervace, filtr správce).
 * $obdobi je klíč z OBDOBI_REZERVACI. Budoucí se řadí od nejbližší, minulé
 * od nejnovější. Ke každé rezervaci se doplní seznam zařízení, popis stavu
 * a příznak, zda ji uživatel $kdo smí zrušit.
 */
function seznamRezervaci(?int $uzivatelId, string $obdobi, array $kdo, DateTimeImmutable $ted): array
{
    $podminky = [];
    $parametry = [];

    if ($uzivatelId !== null) {
        $podminky[] = 'r.uzivatel_id = ?';
        $parametry[] = $uzivatelId;
    }

    // Směr řazení nejde předat parametrem, vybírá se proto z pevných hodnot
    if ($obdobi === 'budouci') {
        $podminky[] = 'r.konec > ?';
        $parametry[] = sqlCas($ted);
        $razeni = 'r.zacatek ASC';
    } elseif ($obdobi === 'minule') {
        $podminky[] = 'r.konec <= ?';
        $parametry[] = sqlCas($ted);
        $razeni = 'r.zacatek DESC';
    } else {
        $razeni = 'r.zacatek DESC';
    }

    $where = $podminky === [] ? '' : 'WHERE ' . implode(' AND ', $podminky);

    $radky = db()->all(
        "SELECT r.*, u.jmeno, u.prijmeni, zu.jmeno AS zrusil_jmeno, zu.prijmeni AS zrusil_prijmeni,
                GROUP_CONCAT(z.inventarni_cislo ORDER BY z.inventarni_cislo SEPARATOR ', ') AS zarizeni,
                COUNT(z.id) AS pocet_zarizeni
         FROM rezervace r
         JOIN uzivatel u ON u.id = r.uzivatel_id
         LEFT JOIN uzivatel zu ON zu.id = r.zrusil_id
         LEFT JOIN rezervace_zarizeni rz ON rz.rezervace_id = r.id
         LEFT JOIN zarizeni z ON z.id = rz.zarizeni_id
         $where
         GROUP BY r.id
         ORDER BY $razeni, r.id",
        $parametry
    );

    foreach ($radky as $i => $r) {
        $radky[$i]['stav'] = stavRezervace($r, $ted);
        $radky[$i]['lze_zrusit'] = lzeZrusit($r, $kdo, $ted);
    }

    return $radky;
}

/** Stav rezervace pro výpis: zrušená, budoucí, probíhá, nebo proběhla. */
function stavRezervace(array $rezervace, DateTimeImmutable $ted): string
{
    if ($rezervace['zruseno_v'] !== null) {
        return 'zrušená';
    }

    if (new DateTimeImmutable($rezervace['zacatek']) > $ted) {
        return 'budoucí';
    }

    return new DateTimeImmutable($rezervace['konec']) > $ted ? 'probíhá' : 'proběhla';
}
