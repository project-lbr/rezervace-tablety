<?php

declare(strict_types=1);

/**
 * Úvodní adresa aplikace. Přihlášeného pošle na přehled, ostatní na přihlášení.
 */

require_once __DIR__ . '/../config/bootstrap.php';

redirect(uzivatel() === null ? 'prihlaseni.php' : 'prehled.php');
