<?php
/**
 * Seznam rezervací. Sdílí ho stránka Moje rezervace i výpis všech rezervací
 * pro správce, který má navíc sloupec Učitel a filtr podle učitele.
 *
 * Proměnné: $titulek, $rezervace, $obdobi, $stranka (název skriptu pro filtr
 * a návrat po zrušení), $sUcitelem (bool), $ucitele (id => jméno, jen správce),
 * $filtrUcitel (id nebo null).
 */

// Třída CSS podle stavu, v názvech tříd se diakritice vyhýbáme
$tridyStavu = ['zrušená' => 'zrusena', 'budoucí' => 'budouci', 'probíhá' => 'probiha', 'proběhla' => 'probehla'];
?>
<h1><?= e($titulek) ?></h1>

<form method="get" action="<?= e($stranka) ?>" class="formular filtr">
    <p>
        <label for="obdobi">Období</label>
        <select id="obdobi" name="obdobi">
            <?php foreach (OBDOBI_REZERVACI as $klic => $popis): ?>
                <option value="<?= e($klic) ?>" <?= $klic === $obdobi ? 'selected' : '' ?>><?= e($popis) ?></option>
            <?php endforeach; ?>
        </select>
    </p>
    <?php if ($sUcitelem): ?>
        <p>
            <label for="ucitel">Učitel</label>
            <select id="ucitel" name="ucitel">
                <option value="">všichni</option>
                <?php foreach ($ucitele as $id => $jmeno): ?>
                    <option value="<?= e($id) ?>" <?= $id === $filtrUcitel ? 'selected' : '' ?>><?= e($jmeno) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
    <?php endif; ?>
    <p><button type="submit">Filtrovat</button></p>
</form>

<?php if ($rezervace === []): ?>
    <p>Žádné rezervace.</p>
<?php else: ?>
    <div class="tabulka-obal">
        <table class="tabulka rezervace">
            <caption>Počet rezervací: <?= e(count($rezervace)) ?></caption>
            <thead>
                <tr>
                    <th scope="col">Č.</th>
                    <th scope="col">Termín</th>
                    <?php if ($sUcitelem): ?>
                        <th scope="col">Učitel</th>
                    <?php endif; ?>
                    <th scope="col">Třída a účel</th>
                    <th scope="col">Zařízení</th>
                    <th scope="col">Stav</th>
                    <th scope="col"><span class="skryte">Akce</span></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rezervace as $r): ?>
                    <tr class="<?= $r['stav'] === 'zrušená' ? 'zrusena' : '' ?>">
                        <td><?= e($r['id']) ?></td>
                        <td><?= e(formatTermin($r['zacatek'], $r['konec'])) ?></td>
                        <?php if ($sUcitelem): ?>
                            <td><?= e(celeJmeno($r)) ?></td>
                        <?php endif; ?>
                        <td><strong><?= e($r['trida']) ?></strong><br><?= e($r['ucel']) ?></td>
                        <td>
                            <?= e($r['zarizeni'] ?? '') ?>
                            <?php if ((int) $r['pocet_zarizeni'] > 1): ?>
                                <br><small>celkem <?= e($r['pocet_zarizeni']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="stitek stitek-<?= e($tridyStavu[$r['stav']] ?? '') ?>"><?= e($r['stav']) ?></span>
                            <?php if ($r['zruseno_v'] !== null): ?>
                                <br><small><?= e(formatDatum($r['zruseno_v'])) ?>,
                                    <?= e(celeJmeno($r, 'zrusil_')) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($r['lze_zrusit']): ?>
                                <form method="post" action="rezervace-zrusit.php" data-potvrdit="Opravdu zrušit rezervaci č. <?= e($r['id']) ?>?">
                                    <?= csrfPole() ?>
                                    <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                                    <input type="hidden" name="zpet" value="<?= e($stranka) ?>">
                                    <button type="submit" class="nebezpecne">Zrušit</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
