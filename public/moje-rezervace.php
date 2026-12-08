<?php

declare(strict_types=1);

/** Rezervace přihlášeného uživatele. Budoucí jde zrušit. */

require_once __DIR__ . '/../config/bootstrap.php';

$uzivatel = vyzadujPrihlaseni();

$obdobi = input($_GET, 'obdobi', 'budouci');
$obdobi = isset(OBDOBI_REZERVACI[$obdobi]) ? $obdobi : 'budouci';

stranka('rezervace-seznam', [
    'titulek' => 'Moje rezervace',
    'rezervace' => seznamRezervaci((int) $uzivatel['id'], $obdobi, $uzivatel, ted()),
    'obdobi' => $obdobi,
    'stranka' => 'moje-rezervace.php',
    'sUcitelem' => false,
]);
