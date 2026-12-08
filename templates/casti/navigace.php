<?php
/**
 * Hlavní menu podle role. Skrytí odkazů je jen pro přehlednost, oprávnění
 * kontroluje každá stránka sama.
 *
 * Odhlášení mění stav (ruší session), proto je to formulář odesílaný POST,
 * ne odkaz.
 */

if ($prihlaseny === null) {
    return;
}

$polozky = [
    'prehled.php' => 'Přehled',
    'rezervace-nova.php' => 'Nová rezervace',
    'moje-rezervace.php' => 'Moje rezervace',
];

if ($prihlaseny['role'] === 'spravce') {
    $polozky += [
        'sprava-rezervace.php' => 'Všechny rezervace',
        'sprava-zarizeni.php' => 'Zařízení',
        'sprava-ucitelu.php' => 'Učitelé',
    ];
}

// Podstránky správy zařízení zvýrazní položku Zařízení
$zvyraznena = in_array($aktualniStranka, ['zarizeni-upravit.php', 'zarizeni-stav.php'], true)
    ? 'sprava-zarizeni.php'
    : $aktualniStranka;
?>
<nav class="navigace" aria-label="Hlavní menu">
    <ul>
        <?php foreach ($polozky as $odkaz => $text): ?>
            <li>
                <a href="<?= e($odkaz) ?>" <?= $odkaz === $zvyraznena ? 'aria-current="page"' : '' ?>><?= e($text) ?></a>
            </li>
        <?php endforeach; ?>
    </ul>

    <form class="odhlaseni" method="post" action="odhlaseni.php">
        <?= csrfPole() ?>
        <span class="kdo">
            <?= e(celeJmeno($prihlaseny)) ?>
            <small>(<?= $prihlaseny['role'] === 'spravce' ? 'správce' : 'učitel' ?>)</small>
        </span>
        <button type="submit" class="tlacitko-odkaz">Odhlásit</button>
    </form>
</nav>
