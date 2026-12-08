<?php

declare(strict_types=1);

/**
 * Správce: seznam účtů, založení účtu učitele a jeho deaktivace.
 *
 * Formuláře na stránce se rozlišují skrytým polem akce.
 */

require_once __DIR__ . '/../config/bootstrap.php';

$spravce = vyzadujSpravce();

$hodnoty = ['jmeno' => '', 'prijmeni' => '', 'email' => ''];
$chyby = [];

if (jePost()) {
    overCsrf();

    $akce = input($_POST, 'akce');

    if ($akce === 'aktivni') {
        $id = ciselneId($_POST);
        $aktivni = input($_POST, 'aktivni') === '1';

        if ($id !== null && nastavAktivni($id, $aktivni)) {
            flash('ok', $aktivni ? 'Účet byl aktivován.' : 'Účet byl deaktivován, uživatel se už nepřihlásí.');
        } else {
            flash('chyba', 'Stav účtu se nezměnil.');
        }

        redirect('sprava-ucitelu.php');
    }

    if ($akce === 'novy') {
        $hodnoty = [
            'jmeno' => input($_POST, 'jmeno'),
            'prijmeni' => input($_POST, 'prijmeni'),
            'email' => mb_strtolower(input($_POST, 'email'), 'UTF-8'),
        ];
        // Heslo se neořezává o mezery, jsou jeho součástí
        $heslo = $_POST['heslo'] ?? '';
        $data = $hodnoty + ['heslo' => is_string($heslo) ? $heslo : ''];

        $chyby = overNovehoUcitele($data);

        if ($chyby === []) {
            vytvorUcitele($data);
            flash('ok', 'Účet učitele ' . $data['email'] . ' byl založen.');
            redirect('sprava-ucitelu.php');
        }
    } else {
        chyba(400, 'Neznámá akce.');
    }
}

stranka('ucitele', [
    'titulek' => 'Učitelé',
    'uzivatele' => seznamUzivatelu(),
    'hodnoty' => $hodnoty,
    'chyby' => $chyby,
], $chyby === [] ? 200 : 422);
