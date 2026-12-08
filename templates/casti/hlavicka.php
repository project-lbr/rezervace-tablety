<?php
/**
 * Začátek každé stránky: <head>, záhlaví s navigací a otevření <main>.
 *
 * Proměnné: $titulek, $prihlaseny (null, když nikdo není přihlášený),
 * $zpravy, $aktualniStranka. Připravuje je funkce stranka().
 */
?>
<!DOCTYPE html>
<html lang="cs">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light">
    <title><?= e($titulek) ?> | <?= e(config('app_name', 'Rezervace')) ?></title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/app.js" defer></script>
</head>

<body>
    <a class="preskocit" href="#obsah">Přejít na obsah</a>

    <header class="zahlavi">
        <div class="zahlavi-obsah">
            <a class="logo" href="index.php"><?= e(config('app_name', 'Rezervace')) ?></a>
            <?php require __DIR__ . '/navigace.php'; ?>
        </div>
    </header>

    <main id="obsah">
        <?php require __DIR__ . '/zpravy.php'; ?>
