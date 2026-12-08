<?php

declare(strict_types=1);

/**
 * Zrušení rezervace. Jen POST, nemá vlastní stránku.
 *
 * Učitel zruší jen svou budoucí rezervaci, správce kteroukoli budoucí.
 * Vlastnictví se ověřuje podle záznamu v databázi, ne podle toho, odkud
 * požadavek přišel, takže změna id ve formuláři nepomůže.
 */

require_once __DIR__ . '/../config/bootstrap.php';

$uzivatel = vyzadujPrihlaseni();

if (!jePost()) {
    chyba(405, 'Rezervaci jde zrušit jen tlačítkem Zrušit.');
}

overCsrf();

// Návrat jen na stránky z pevného seznamu, nikdy na adresu z formuláře
$zpet = input($_POST, 'zpet');
$zpet = $zpet === 'sprava-rezervace.php' && jeSpravce($uzivatel) ? $zpet : 'moje-rezervace.php';

$id = ciselneId($_POST);
$rezervace = $id === null ? null : najdiRezervaci($id);

if ($rezervace === null) {
    chyba(404, 'Rezervace neexistuje.');
}

if (!jeSpravce($uzivatel) && (int) $rezervace['uzivatel_id'] !== (int) $uzivatel['id']) {
    chyba(403, 'Můžete zrušit jen svou rezervaci.');
}

$ted = ted();

if (!lzeZrusit($rezervace, $uzivatel, $ted) || !zrusRezervaci($id, $uzivatel, $ted)) {
    flash('chyba', $rezervace['zruseno_v'] !== null
        ? 'Rezervace č. ' . $id . ' už je zrušená.'
        : 'Rezervace č. ' . $id . ' už začala nebo proběhla, zrušit jde jen budoucí rezervaci.');
    redirect($zpet);
}

flash('ok', 'Rezervace č. ' . $id . ' byla zrušena.');
redirect($zpet);
