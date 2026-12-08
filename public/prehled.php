<?php

declare(strict_types=1);

/**
 * Přehled zařízení a jejich volna v zadaném termínu.
 *
 * Termín se zadává v adrese (GET), stránka nic nemění. Bez zadaného termínu
 * se ukáže nejbližší celá hodina.
 */

require_once __DIR__ . '/../config/bootstrap.php';

vyzadujPrihlaseni();

$ted = ted();
$chyby = [];

if (isset($_GET['od']) || isset($_GET['do'])) {
    $od = parsujTermin(input($_GET, 'od'));
    $do = parsujTermin(input($_GET, 'do'));

    if ($od === null) {
        $chyby['od'] = 'Zadejte platné datum a čas.';
    }

    if ($do === null) {
        $chyby['do'] = 'Zadejte platné datum a čas.';
    } elseif ($od !== null && $do <= $od) {
        $chyby['do'] = 'Konec musí být později než začátek.';
    }
} else {
    $od = $ted->setTime((int) $ted->format('G'), 0)->modify('+1 hour');
    $do = $od->modify('+45 minutes');
}

$zarizeni = [];
$pocetVolnych = 0;

if ($chyby === []) {
    $obsazeni = obsazeniVTerminu($od, $do);

    foreach (seznamZarizeni(['v_provozu', 'v_oprave']) as $z) {
        $z['obsazeni'] = $obsazeni[(int) $z['id']] ?? [];

        if ($z['stav'] === 'v_provozu' && $z['obsazeni'] === []) {
            $pocetVolnych++;
        }

        $zarizeni[] = $z;
    }
}

stranka('prehled', [
    'titulek' => 'Přehled zařízení',
    'od' => $od,
    'do' => $do,
    'chyby' => $chyby,
    'zarizeni' => $zarizeni,
    'pocetVolnych' => $pocetVolnych,
], $chyby === [] ? 200 : 422);
