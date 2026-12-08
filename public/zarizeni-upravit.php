<?php

declare(strict_types=1);

/**
 * Správce: nové zařízení (bez id) nebo úprava existujícího (?id=5).
 */

require_once __DIR__ . '/../config/bootstrap.php';

vyzadujSpravce();

$id = ciselneId(jePost() ? $_POST : $_GET);
$zarizeni = null;

if ($id !== null) {
    $zarizeni = najdiZarizeni($id);

    if ($zarizeni === null) {
        chyba(404, 'Zařízení neexistuje.');
    }
}

$chyby = [];

if (jePost()) {
    overCsrf();

    $hodnoty = [
        'inventarni_cislo' => mb_strtoupper(input($_POST, 'inventarni_cislo'), 'UTF-8'),
        'nazev' => input($_POST, 'nazev'),
        'model' => input($_POST, 'model'),
        'poznamka' => input($_POST, 'poznamka'),
    ];

    $chyby = overZarizeni($hodnoty, $id);

    if ($chyby === []) {
        ulozZarizeni($id, $hodnoty);
        flash('ok', 'Zařízení ' . $hodnoty['inventarni_cislo'] . ($id === null ? ' bylo přidáno.' : ' bylo uloženo.'));
        redirect('sprava-zarizeni.php');
    }
} else {
    $hodnoty = [
        'inventarni_cislo' => $zarizeni['inventarni_cislo'] ?? '',
        'nazev' => $zarizeni['nazev'] ?? '',
        'model' => $zarizeni['model'] ?? '',
        'poznamka' => $zarizeni['poznamka'] ?? '',
    ];
}

stranka('zarizeni-formular', [
    'titulek' => $id === null ? 'Nové zařízení' : 'Úprava zařízení ' . $zarizeni['inventarni_cislo'],
    'id' => $id,
    'hodnoty' => $hodnoty,
    'chyby' => $chyby,
], $chyby === [] ? 200 : 422);
