<?php
/**
 * Změna stavu zařízení. Ve dvou krocích: výběr nového stavu, a pokud má
 * zařízení budoucí rezervace, jejich výpis a potvrzení.
 *
 * Proměnné: $zarizeni, $novyStav (null v prvním kroku), $dotcene, $chyba.
 */
?>
<h1>Stav zařízení <?= e($zarizeni['inventarni_cislo']) ?></h1>

<p><?= e($zarizeni['nazev']) ?><?= $zarizeni['model'] !== '' ? ', ' . e($zarizeni['model']) : '' ?>.
    Současný stav: <span class="stitek stitek-<?= e($zarizeni['stav']) ?>"><?= e(nazevStavu($zarizeni['stav'])) ?></span></p>

<?php if ($chyba !== ''): ?>
    <p class="zprava zprava-chyba" role="alert"><?= e($chyba) ?></p>
<?php endif; ?>

<?php if ($novyStav === null): ?>
    <form method="post" action="zarizeni-stav.php?id=<?= e($zarizeni['id']) ?>" class="formular">
        <?= csrfPole() ?>
        <input type="hidden" name="id" value="<?= e($zarizeni['id']) ?>">
        <fieldset>
            <legend>Nový stav</legend>
            <?php foreach (STAVY_ZARIZENI as $stav => $popis): ?>
                <p class="volba">
                    <label>
                        <input type="radio" name="stav" value="<?= e($stav) ?>" <?= $stav === $zarizeni['stav'] ? 'checked' : '' ?>>
                        <?= e($popis) ?>
                    </label>
                </p>
            <?php endforeach; ?>
        </fieldset>
        <p class="napoveda">Zařízení v opravě ani vyřazené nejde rezervovat. Vyřazením se záznam nemaže,
            historie rezervací zůstává. Pokud má zařízení budoucí rezervace, před změnou se zobrazí.</p>
        <p class="akce">
            <button type="submit">Pokračovat</button>
            <a href="sprava-zarizeni.php">Zpět na seznam</a>
        </p>
    </form>
<?php else: ?>
    <section class="karta upozorneni">
        <h2>Potvrzení: <?= e(nazevStavu($zarizeni['stav'])) ?> → <?= e(nazevStavu($novyStav)) ?></h2>
        <p>Zařízení je v <?= e(count($dotcene)) ?> budoucích rezervacích. Po potvrzení se z nich odebere.
            Rezervace, ve které je jako jediné, se zruší. Probíhající a minulé rezervace zůstanou beze změny.</p>

        <div class="tabulka-obal">
            <table class="tabulka">
                <thead>
                    <tr>
                        <th scope="col">Č.</th>
                        <th scope="col">Termín</th>
                        <th scope="col">Učitel</th>
                        <th scope="col">Třída a účel</th>
                        <th scope="col">Co se stane</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($dotcene as $r): ?>
                        <tr>
                            <td><?= e($r['id']) ?></td>
                            <td><?= e(formatTermin($r['zacatek'], $r['konec'])) ?></td>
                            <td><?= e(celeJmeno($r)) ?></td>
                            <td><strong><?= e($r['trida']) ?></strong><br><?= e($r['ucel']) ?></td>
                            <td>
                                <?php if ((int) $r['pocet_zarizeni'] <= 1): ?>
                                    <span class="stitek stitek-zrusena">rezervace se zruší</span>
                                <?php else: ?>
                                    zařízení se odebere, zbude <?= e((int) $r['pocet_zarizeni'] - 1) ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <form method="post" action="zarizeni-stav.php?id=<?= e($zarizeni['id']) ?>" class="akce">
            <?= csrfPole() ?>
            <input type="hidden" name="id" value="<?= e($zarizeni['id']) ?>">
            <input type="hidden" name="stav" value="<?= e($novyStav) ?>">
            <input type="hidden" name="potvrzeno" value="1">
            <button type="submit" class="nebezpecne">Potvrdit změnu stavu</button>
            <a href="zarizeni-stav.php?id=<?= e($zarizeni['id']) ?>">Zpět</a>
        </form>
    </section>
<?php endif; ?>
