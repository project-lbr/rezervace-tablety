<?php

declare(strict_types=1);

/** Správce: seznam všech zařízení včetně vyřazených. */

require_once __DIR__ . '/../config/bootstrap.php';

vyzadujSpravce();

$zarizeni = seznamZarizeni();
$pocty = array_count_values(array_column($zarizeni, 'stav'));

stranka('zarizeni-seznam', [
    'titulek' => 'Zařízení',
    'zarizeni' => $zarizeni,
    'pocty' => $pocty,
]);
