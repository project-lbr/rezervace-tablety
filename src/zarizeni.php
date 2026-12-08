<?php

declare(strict_types=1);

/**
 * Práce se zařízeními (tablety).
 *
 * Zařízení se nikdy nemaže. Když dosloužilo, správce ho vyřadí a jeho
 * historie rezervací zůstane.
 */

/** Stavy zařízení: hodnota ve sloupci stav => text pro uživatele. */
const STAVY_ZARIZENI = [
    'v_provozu' => 'v provozu',
    'v_oprave' => 'v opravě',
    'vyrazene' => 'vyřazené',
];

/** Text stavu pro výpis. */
function nazevStavu(string $stav): string
{
    return STAVY_ZARIZENI[$stav] ?? $stav;
}

/**
 * Seznam zařízení seřazený podle inventárního čísla.
 *
 * Parametrem jde omezit stavy, třeba jen na ['v_provozu'].
 */
function seznamZarizeni(array $stavy = []): array
{
    if ($stavy === []) {
        return db()->all('SELECT * FROM zarizeni ORDER BY inventarni_cislo');
    }

    $stavy = array_values($stavy);
    $otazniky = implode(',', array_fill(0, count($stavy), '?'));

    return db()->all("SELECT * FROM zarizeni WHERE stav IN ($otazniky) ORDER BY inventarni_cislo", $stavy);
}

/** Jedno zařízení podle id, nebo null. */
function najdiZarizeni(int $id): ?array
{
    return db()->one('SELECT * FROM zarizeni WHERE id = ?', [$id]);
}

/**
 * Kontrola formuláře zařízení. $id je null u nového zařízení.
 *
 * Inventární číslo se převádí na velká písmena, aby TAB-001 a tab-001
 * nebyla dvě různá zařízení.
 */
function overZarizeni(array $data, ?int $id): array
{
    $chyby = [];

    if (!preg_match('~^[A-Z0-9][A-Z0-9./-]{1,29}$~', $data['inventarni_cislo'])) {
        $chyby['inventarni_cislo'] = 'Inventární číslo má 2 až 30 znaků: písmena bez diakritiky, číslice, pomlčka, tečka nebo lomítko.';
    } else {
        $jine = db()->one(
            'SELECT id FROM zarizeni WHERE inventarni_cislo = ? AND id <> ?',
            [$data['inventarni_cislo'], $id ?? 0]
        );

        if ($jine !== null) {
            $chyby['inventarni_cislo'] = 'Zařízení s tímto inventárním číslem už existuje.';
        }
    }

    if (!delkaMezi($data['nazev'], 1, 100)) {
        $chyby['nazev'] = 'Zadejte název (nejvýše 100 znaků).';
    }

    if (!delkaMezi($data['model'], 0, 100)) {
        $chyby['model'] = 'Model smí mít nejvýše 100 znaků.';
    }

    if (!delkaMezi($data['poznamka'], 0, 1000)) {
        $chyby['poznamka'] = 'Poznámka smí mít nejvýše 1000 znaků.';
    }

    return $chyby;
}

/**
 * Uloží nové zařízení (bez $id) nebo úpravu existujícího a vrátí jeho id.
 *
 * Nové zařízení je vždy v provozu. Stav se mění zvlášť přes zmenStavZarizeni(),
 * protože změna stavu má dopad na budoucí rezervace.
 */
function ulozZarizeni(?int $id, array $data): int
{
    $poznamka = $data['poznamka'] === '' ? null : $data['poznamka'];

    if ($id === null) {
        db()->run(
            "INSERT INTO zarizeni (inventarni_cislo, nazev, model, poznamka, stav) VALUES (?, ?, ?, ?, 'v_provozu')",
            [$data['inventarni_cislo'], $data['nazev'], $data['model'], $poznamka]
        );

        return db()->lastId();
    }

    db()->run(
        'UPDATE zarizeni SET inventarni_cislo = ?, nazev = ?, model = ?, poznamka = ? WHERE id = ?',
        [$data['inventarni_cislo'], $data['nazev'], $data['model'], $poznamka, $id]
    );

    return $id;
}

/**
 * Budoucí platné rezervace, ve kterých je zařízení.
 *
 * Budoucí = ještě nezačala. Probíhající a minulé rezervace se změnou stavu
 * zařízení nemění. U každé rezervace je i počet jejích zařízení: když je
 * jediné, rezervace se při odebrání zruší.
 */
function dotceneRezervace(int $zarizeniId, DateTimeImmutable $ted, bool $zamknout = false): array
{
    $sql = 'SELECT r.id, r.zacatek, r.konec, r.trida, r.ucel, u.jmeno, u.prijmeni,
                   (SELECT COUNT(*) FROM rezervace_zarizeni x WHERE x.rezervace_id = r.id) AS pocet_zarizeni
            FROM rezervace_zarizeni rz
            JOIN rezervace r ON r.id = rz.rezervace_id
            JOIN uzivatel u ON u.id = r.uzivatel_id
            WHERE rz.zarizeni_id = ?
              AND r.zruseno_v IS NULL
              AND r.zacatek > ?
            ORDER BY r.zacatek';

    return db()->all($sql . ($zamknout ? ' FOR UPDATE' : ''), [$zarizeniId, sqlCas($ted)]);
}

/**
 * Změní stav zařízení.
 *
 * Při přechodu do opravy nebo vyřazení se zařízení odebere ze všech budoucích
 * rezervací. Rezervace, ve které by tím nezbylo žádné zařízení, se místo toho
 * zruší (označí, nemaže se) a jako rušitel se zapíše správce. Všechno proběhne
 * v jedné transakci, takže nemůže zůstat napůl hotové.
 *
 * Vrací ['odebrano' => počet rezervací, ze kterých zařízení zmizelo,
 *        'zruseno' => počet rezervací, které se zrušily].
 */
function zmenStavZarizeni(int $id, string $stav, int $spravceId, DateTimeImmutable $ted): array
{
    if (!isset(STAVY_ZARIZENI[$stav])) {
        throw new InvalidArgumentException('Neznámý stav zařízení.');
    }

    $vysledek = ['odebrano' => 0, 'zruseno' => 0];
    $pdo = db()->pdo();
    $pdo->beginTransaction();

    try {
        // Zámek řádku zařízení: souběžná rezervace tohoto zařízení počká,
        // až změna stavu doběhne, a pak už uvidí nový stav
        db()->run('SELECT id FROM zarizeni WHERE id = ? FOR UPDATE', [$id]);
        db()->run('UPDATE zarizeni SET stav = ? WHERE id = ?', [$stav, $id]);

        if ($stav !== 'v_provozu') {
            foreach (dotceneRezervace($id, $ted, true) as $rezervace) {
                if ((int) $rezervace['pocet_zarizeni'] <= 1) {
                    // Jediné zařízení rezervace: rezervace se zruší a vazba
                    // zůstane, aby bylo v historii vidět, co bylo rezervované
                    db()->run(
                        'UPDATE rezervace SET zruseno_v = ?, zrusil_id = ? WHERE id = ? AND zruseno_v IS NULL',
                        [sqlCas($ted), $spravceId, (int) $rezervace['id']]
                    );
                    $vysledek['zruseno']++;
                } else {
                    db()->run(
                        'DELETE FROM rezervace_zarizeni WHERE rezervace_id = ? AND zarizeni_id = ?',
                        [(int) $rezervace['id'], $id]
                    );
                    $vysledek['odebrano']++;
                }
            }
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    return $vysledek;
}
