<?php
/**
 * Formulář nové rezervace.
 *
 * Proměnné: $hodnoty (vyplněné hodnoty: zacatek, konec jako text, trida, ucel,
 * zarizeni jako pole id), $chyby (chyby polí), $chybyFormulare (kolize a
 * nedostupná zařízení, vypisuje je casti/zpravy.php), $zarizeni (zařízení
 * v provozu, u každého 'obsazeni' ve zvoleném termínu), $limity.
 */
?>
<h1>Nová rezervace</h1>

<p class="napoveda">Rezervace smí trvat nejvýše <?= e($limity['delka']) ?> a začínat nejvýše
    <?= e($limity['dni']) ?> dní dopředu. Navazující termíny nevadí: když jedna rezervace končí v 9:40,
    další může v 9:40 začít.</p>

<form method="post" action="rezervace-nova.php" class="formular" novalidate>
    <?= csrfPole() ?>

    <fieldset>
        <legend>Termín</legend>
        <p>
            <label for="zacatek">Začátek</label>
            <input type="datetime-local" id="zacatek" name="zacatek" value="<?= e($hodnoty['zacatek']) ?>" required
                data-min-ted <?= isset($chyby['zacatek']) ? 'aria-invalid="true" aria-describedby="chyba-zacatek"' : '' ?>>
            <?php $pole = 'zacatek'; require __DIR__ . '/casti/chyba-pole.php'; ?>
        </p>
        <p>
            <label for="konec">Konec</label>
            <input type="datetime-local" id="konec" name="konec" value="<?= e($hodnoty['konec']) ?>" required
                data-min-ted <?= isset($chyby['konec']) ? 'aria-invalid="true" aria-describedby="chyba-konec"' : '' ?>>
            <?php $pole = 'konec'; require __DIR__ . '/casti/chyba-pole.php'; ?>
        </p>
    </fieldset>

    <fieldset>
        <legend>Pro koho a proč</legend>
        <p>
            <label for="trida">Třída nebo skupina</label>
            <input type="text" id="trida" name="trida" value="<?= e($hodnoty['trida']) ?>" maxlength="20"
                placeholder="např. 7.B" required <?= isset($chyby['trida']) ? 'aria-invalid="true"' : '' ?>>
            <?php $pole = 'trida'; require __DIR__ . '/casti/chyba-pole.php'; ?>
        </p>
        <p>
            <label for="ucel">Účel</label>
            <input type="text" id="ucel" name="ucel" value="<?= e($hodnoty['ucel']) ?>" maxlength="255"
                placeholder="např. Zeměpis: práce s mapou" required <?= isset($chyby['ucel']) ? 'aria-invalid="true"' : '' ?>>
            <?php $pole = 'ucel'; require __DIR__ . '/casti/chyba-pole.php'; ?>
        </p>
    </fieldset>

    <fieldset>
        <legend>Zařízení</legend>
        <?php $pole = 'zarizeni'; require __DIR__ . '/casti/chyba-pole.php'; ?>
        <?php if ($zarizeni === []): ?>
            <p>Žádné zařízení není v provozu.</p>
        <?php else: ?>
            <p class="napoveda">Nabízí se jen zařízení v provozu. U obsazených je uvedeno, kdo je ve zvoleném termínu má.</p>
            <ul class="seznam-zarizeni">
                <?php foreach ($zarizeni as $z): ?>
                    <li class="<?= $z['obsazeni'] === [] ? '' : 'obsazene' ?>">
                        <label>
                            <input type="checkbox" name="zarizeni[]" value="<?= e($z['id']) ?>" class="vyber-zarizeni"
                                <?= in_array((int) $z['id'], $hodnoty['zarizeni'], true) ? 'checked' : '' ?>>
                            <strong><?= e($z['inventarni_cislo']) ?></strong> <?= e($z['nazev']) ?>
                            <?php foreach ($z['obsazeni'] as $o): ?>
                                <small class="obsazeno">obsazeno: č. <?= e($o['rezervace_id']) ?>, <?= e(celeJmeno($o)) ?>,
                                    <?= e(formatTermin($o['zacatek'], $o['konec'])) ?></small>
                            <?php endforeach; ?>
                        </label>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p><button type="button" class="vedlejsi" data-vybrat-vse=".vyber-zarizeni" hidden>Vybrat všechna</button></p>
        <?php endif; ?>
    </fieldset>

    <p class="akce">
        <button type="submit">Vytvořit rezervaci</button>
        <a href="prehled.php">Zpět na přehled</a>
    </p>
</form>
