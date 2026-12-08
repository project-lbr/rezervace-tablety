<?php

declare(strict_types=1);

/**
 * Odhlášení. Mění stav, proto jen metodou POST s CSRF tokenem, aby uživatele
 * nešlo odhlásit pouhým odkazem nebo obrázkem na cizí stránce.
 */

require_once __DIR__ . '/../config/bootstrap.php';

if (!jePost()) {
    chyba(405, 'Odhlásit se jde jen tlačítkem Odhlásit.');
}

overCsrf();
odhlas();
flash('ok', 'Byli jste odhlášeni.');
redirect('prihlaseni.php');
