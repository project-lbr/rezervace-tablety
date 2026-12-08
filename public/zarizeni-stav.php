<?php

declare(strict_types=1);

/**
 * Správce: změna stavu zařízení (v provozu, v opravě, vyřazené).
 *
 * 1. GET: výběr nového stavu.
 * 2. POST bez potvrzení: když má zařízení budoucí rezervace a nový stav ho
 *    vyřadí z provozu, zobrazí se tyto rezervace a čeká se na potvrzení.
 *    Nic se zatím nemění.
 * 3. POST s potvrzením (nebo bez dotčených rezervací): změna se provede
 *    a stránka přesměruje na seznam zařízení.
 */

require_once __DIR__ . '/../config/bootstrap.php';

$spravce = vyzadujSpravce();

$id = ciselneId(jePost() ? $_POST : $_GET);
$zarizeni = $id === null ? null : najdiZarizeni($id);

if ($zarizeni === null) {
    chyba(404, 'Zařízení neexistuje.');
}

$novyStav = null;
$dotcene = [];
$chyba = '';

if (jePost()) {
    overCsrf();

    $stav = input($_POST, 'stav');
    $ted = ted();

    if (!isset(STAVY_ZARIZENI[$stav])) {
        $chyba = 'Vyberte jeden z nabízených stavů.';
    } elseif ($stav === $zarizeni['stav']) {
        $chyba = 'Zařízení už je ' . nazevStavu($stav) . '.';
    } else {
        $dotcene = $stav === 'v_provozu' ? [] : dotceneRezervace($id, $ted);

        if ($dotcene !== [] && input($_POST, 'potvrzeno') !== '1') {
            $novyStav = $stav;
        } else {
            $vysledek = zmenStavZarizeni($id, $stav, (int) $spravce['id'], $ted);

            $zprava = 'Zařízení ' . $zarizeni['inventarni_cislo'] . ' je nyní ' . nazevStavu($stav) . '.';

            if ($vysledek['odebrano'] > 0) {
                $zprava .= ' Odebráno z budoucích rezervací: ' . $vysledek['odebrano'] . '.';
            }

            if ($vysledek['zruseno'] > 0) {
                $zprava .= ' Zrušené rezervace, kde bylo jediné: ' . $vysledek['zruseno'] . '.';
            }

            flash('ok', $zprava);
            redirect('sprava-zarizeni.php');
        }
    }
}

stranka('zarizeni-stav', [
    'titulek' => 'Stav zařízení ' . $zarizeni['inventarni_cislo'],
    'zarizeni' => $zarizeni,
    'novyStav' => $novyStav,
    'dotcene' => $dotcene,
    'chyba' => $chyba,
], $chyba === '' ? 200 : 422);
