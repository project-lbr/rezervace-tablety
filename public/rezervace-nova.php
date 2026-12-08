<?php

declare(strict_types=1);

/**
 * Nová rezervace (učitel i správce).
 *
 * GET zobrazí formulář, předvyplněný z přehledu (termín a vybraná zařízení).
 * POST zkontroluje vstupy, v transakci ověří stav a volno zařízení a uloží.
 * Při chybě se formulář vrátí s vyplněnými hodnotami a kódem 422.
 */

require_once __DIR__ . '/../config/bootstrap.php';

$uzivatel = vyzadujPrihlaseni();
$ted = ted();

$chyby = [];
$chybyFormulare = [];

if (jePost()) {
    overCsrf();

    [$data, $chyby] = overRezervaci($_POST, $ted);

    if ($chyby === []) {
        $vysledek = vytvorRezervaci((int) $uzivatel['id'], $data);

        if (isset($vysledek['id'])) {
            flash('ok', 'Rezervace č. ' . $vysledek['id'] . ' na ' . formatTermin($data['zacatek'], $data['konec']) . ' byla vytvořena.');
            redirect('moje-rezervace.php');
        }

        $chybyFormulare = $vysledek['chyby'];
    }

    $zdroj = $_POST;
} else {
    $zdroj = $_GET;
}

$hodnoty = [
    'zacatek' => input($zdroj, 'zacatek'),
    'konec' => input($zdroj, 'konec'),
    'trida' => input($zdroj, 'trida'),
    'ucel' => input($zdroj, 'ucel'),
    'zarizeni' => seznamId($zdroj['zarizeni'] ?? []),
];

// U zařízení se ukáže, kdo je ve zvoleném termínu má, pokud je termín platný
$od = parsujTermin($hodnoty['zacatek']);
$do = parsujTermin($hodnoty['konec']);
$obsazeni = $od !== null && $do !== null && $do > $od ? obsazeniVTerminu($od, $do) : [];

$zarizeni = [];

foreach (seznamZarizeni(['v_provozu']) as $z) {
    $z['obsazeni'] = $obsazeni[(int) $z['id']] ?? [];
    $zarizeni[] = $z;
}

stranka('rezervace-formular', [
    'titulek' => 'Nová rezervace',
    'hodnoty' => $hodnoty,
    'chyby' => $chyby,
    'chybyFormulare' => $chybyFormulare,
    'nadpisChyb' => 'Rezervaci nejde uložit:',
    'zarizeni' => $zarizeni,
    'limity' => [
        'delka' => popisDelky((int) config('max_delka_hodin', 168)),
        'dni' => (int) config('max_dni_dopredu', 90),
    ],
], $chyby === [] && $chybyFormulare === [] ? 200 : 422);
