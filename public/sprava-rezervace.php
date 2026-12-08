<?php

declare(strict_types=1);

/** Správce: rezervace všech učitelů s filtrem podle období a učitele. */

require_once __DIR__ . '/../config/bootstrap.php';

$uzivatel = vyzadujSpravce();

$obdobi = input($_GET, 'obdobi', 'budouci');
$obdobi = isset(OBDOBI_REZERVACI[$obdobi]) ? $obdobi : 'budouci';

$ucitele = vyberUzivatelu();
$filtrUcitel = ciselneId($_GET, 'ucitel');
$filtrUcitel = isset($ucitele[$filtrUcitel]) ? $filtrUcitel : null;

stranka('rezervace-seznam', [
    'titulek' => 'Všechny rezervace',
    'rezervace' => seznamRezervaci($filtrUcitel, $obdobi, $uzivatel, ted()),
    'obdobi' => $obdobi,
    'stranka' => 'sprava-rezervace.php',
    'sUcitelem' => true,
    'ucitele' => $ucitele,
    'filtrUcitel' => $filtrUcitel,
]);
