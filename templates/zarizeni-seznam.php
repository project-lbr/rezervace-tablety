<?php
/** Správa zařízení. Proměnné: $zarizeni, $pocty (stav => počet). */
?>
<h1>Zařízení</h1>

<p class="akce">
    <a class="tlacitko" href="zarizeni-upravit.php">Přidat zařízení</a>
</p>

<p>
    <?php foreach (STAVY_ZARIZENI as $stav => $popis): ?>
        <span class="stitek stitek-<?= e($stav) ?>"><?= e($popis) ?>: <?= e($pocty[$stav] ?? 0) ?></span>
    <?php endforeach; ?>
</p>

<div class="tabulka-obal">
    <table class="tabulka">
        <caption>Všechna evidovaná zařízení včetně vyřazených</caption>
        <thead>
            <tr>
                <th scope="col">Inventární číslo</th>
                <th scope="col">Název</th>
                <th scope="col">Model</th>
                <th scope="col">Stav</th>
                <th scope="col">Poznámka</th>
                <th scope="col"><span class="skryte">Akce</span></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($zarizeni as $z): ?>
                <tr class="<?= $z['stav'] === 'vyrazene' ? 'zrusena' : '' ?>">
                    <th scope="row"><?= e($z['inventarni_cislo']) ?></th>
                    <td><?= e($z['nazev']) ?></td>
                    <td><?= e($z['model']) ?></td>
                    <td><span class="stitek stitek-<?= e($z['stav']) ?>"><?= e(nazevStavu($z['stav'])) ?></span></td>
                    <td><?= e($z['poznamka'] ?? '') ?></td>
                    <td class="akce-radku">
                        <a href="zarizeni-upravit.php?id=<?= e($z['id']) ?>">Upravit</a>
                        <a href="zarizeni-stav.php?id=<?= e($z['id']) ?>">Změnit stav</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
