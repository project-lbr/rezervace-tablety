<?php
/**
 * Přehled zařízení a jejich volna v termínu.
 *
 * Proměnné: $od, $do (DateTimeImmutable, nebo null při chybném termínu),
 * $chyby (chyby termínu), $zarizeni (řádky s položkou 'obsazeni'),
 * $pocetVolnych.
 */
?>
<h1>Přehled zařízení</h1>

<form method="get" action="prehled.php" class="formular termin">
    <fieldset>
        <legend>Termín</legend>
        <p>
            <label for="od">Od</label>
            <input type="datetime-local" id="od" name="od" value="<?= e(formularCas($od)) ?>" required>
            <?php $pole = 'od'; require __DIR__ . '/casti/chyba-pole.php'; ?>
        </p>
        <p>
            <label for="do">Do</label>
            <input type="datetime-local" id="do" name="do" value="<?= e(formularCas($do)) ?>" required>
            <?php $pole = 'do'; require __DIR__ . '/casti/chyba-pole.php'; ?>
        </p>
        <p><button type="submit">Zobrazit volno</button></p>
    </fieldset>
</form>

<?php if ($od !== null && $do !== null && $chyby === []): ?>
    <p>Termín <strong><?= e(formatTermin($od, $do)) ?></strong>: volných zařízení
        <strong><?= e($pocetVolnych) ?></strong> z <?= e(count($zarizeni)) ?>.</p>

    <form method="get" action="rezervace-nova.php">
        <input type="hidden" name="zacatek" value="<?= e(formularCas($od)) ?>">
        <input type="hidden" name="konec" value="<?= e(formularCas($do)) ?>">

        <div class="tabulka-obal">
            <table class="tabulka">
                <caption>Zařízení v provozu a v opravě (vyřazená se nezobrazují)</caption>
                <thead>
                    <tr>
                        <th scope="col"><span class="skryte">Vybrat</span></th>
                        <th scope="col">Zařízení</th>
                        <th scope="col">Model</th>
                        <th scope="col">V termínu</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($zarizeni as $z): ?>
                        <?php $volne = $z['stav'] === 'v_provozu' && $z['obsazeni'] === []; ?>
                        <tr class="<?= $volne ? 'volne' : 'nedostupne' ?>">
                            <td>
                                <?php if ($volne): ?>
                                    <input type="checkbox" name="zarizeni[]" value="<?= e($z['id']) ?>"
                                        id="z<?= e($z['id']) ?>" class="vyber-zarizeni">
                                <?php endif; ?>
                            </td>
                            <th scope="row">
                                <label for="z<?= e($z['id']) ?>"><?= e($z['inventarni_cislo']) ?></label>
                                <small><?= e($z['nazev']) ?></small>
                            </th>
                            <td><?= e($z['model']) ?></td>
                            <td>
                                <?php if ($z['stav'] !== 'v_provozu'): ?>
                                    <span class="stitek stitek-<?= e($z['stav']) ?>"><?= e(nazevStavu($z['stav'])) ?></span>
                                <?php elseif ($volne): ?>
                                    <span class="stitek stitek-volne">volné</span>
                                <?php else: ?>
                                    <span class="stitek stitek-obsazene">obsazené</span>
                                    <?php foreach ($z['obsazeni'] as $o): ?>
                                        <br><small>č. <?= e($o['rezervace_id']) ?>: <?= e(celeJmeno($o)) ?>, <?= e($o['trida']) ?>,
                                            <?= e(formatTermin($o['zacatek'], $o['konec'])) ?></small>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <p class="akce">
            <button type="submit">Rezervovat vybraná zařízení</button>
            <button type="button" class="vedlejsi" data-vybrat-vse=".vyber-zarizeni" hidden>Vybrat všechna volná</button>
        </p>
    </form>
<?php endif; ?>
