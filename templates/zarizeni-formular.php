<?php
/**
 * Formulář nového zařízení a úpravy existujícího.
 * Proměnné: $titulek, $id (null u nového), $hodnoty, $chyby.
 */
?>
<h1><?= e($titulek) ?></h1>

<form method="post" action="zarizeni-upravit.php<?= $id !== null ? '?id=' . e($id) : '' ?>" class="formular" novalidate>
    <?= csrfPole() ?>
    <?php if ($id !== null): ?>
        <input type="hidden" name="id" value="<?= e($id) ?>">
    <?php endif; ?>

    <p>
        <label for="inventarni_cislo">Inventární číslo</label>
        <input type="text" id="inventarni_cislo" name="inventarni_cislo" value="<?= e($hodnoty['inventarni_cislo']) ?>"
            maxlength="30" placeholder="TAB-017" required <?= isset($chyby['inventarni_cislo']) ? 'aria-invalid="true"' : '' ?>>
        <?php $pole = 'inventarni_cislo'; require __DIR__ . '/casti/chyba-pole.php'; ?>
    </p>
    <p>
        <label for="nazev">Název</label>
        <input type="text" id="nazev" name="nazev" value="<?= e($hodnoty['nazev']) ?>" maxlength="100" required
            <?= isset($chyby['nazev']) ? 'aria-invalid="true"' : '' ?>>
        <?php $pole = 'nazev'; require __DIR__ . '/casti/chyba-pole.php'; ?>
    </p>
    <p>
        <label for="model">Model <small>(nepovinné)</small></label>
        <input type="text" id="model" name="model" value="<?= e($hodnoty['model']) ?>" maxlength="100">
        <?php $pole = 'model'; require __DIR__ . '/casti/chyba-pole.php'; ?>
    </p>
    <p>
        <label for="poznamka">Poznámka <small>(nepovinné)</small></label>
        <textarea id="poznamka" name="poznamka" rows="3" maxlength="1000"><?= e($hodnoty['poznamka']) ?></textarea>
        <?php $pole = 'poznamka'; require __DIR__ . '/casti/chyba-pole.php'; ?>
    </p>

    <?php if ($id === null): ?>
        <p class="napoveda">Nové zařízení bude v provozu. Stav se mění tlačítkem Změnit stav v seznamu zařízení.</p>
    <?php endif; ?>

    <p class="akce">
        <button type="submit">Uložit</button>
        <a href="sprava-zarizeni.php">Zpět na seznam</a>
    </p>
</form>
