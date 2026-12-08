<?php

declare(strict_types=1);

/**
 * Přihlášení e-mailem a heslem.
 *
 * GET zobrazí formulář, POST ověří údaje. Při neúspěchu se vypíše jedna
 * společná hláška, aby nešlo zjistit, jestli e-mail v systému existuje.
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (uzivatel() !== null) {
    redirect('prehled.php');
}

$email = '';
$chyba = '';

if (jePost()) {
    overCsrf();

    $email = input($_POST, 'email');
    $heslo = $_POST['heslo'] ?? '';

    if ($email === '' || !is_string($heslo) || $heslo === '') {
        $chyba = 'Zadejte e-mail i heslo.';
    } elseif (prihlas($email, $heslo)) {
        flash('ok', 'Přihlášení proběhlo úspěšně.');
        redirect('prehled.php');
    } else {
        $chyba = 'Nesprávný e-mail nebo heslo, případně je účet zablokovaný.';
    }
}

stranka('prihlaseni', [
    'titulek' => 'Přihlášení',
    'email' => $email,
    'chyba' => $chyba,
], $chyba === '' ? 200 : 422);
