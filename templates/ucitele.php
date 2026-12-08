<?php
/**
 * Učitelé: seznam účtů a formulář nového účtu.
 * Proměnné: $uzivatele, $hodnoty, $chyby, $prihlaseny.
 */
?>
<h1>Učitelé</h1>

<div class="dva-sloupce">
    <section>
        <h2>Účty</h2>
        <div class="tabulka-obal">
            <table class="tabulka">
                <thead>
                    <tr>
                        <th scope="col">Jméno</th>
                        <th scope="col">E-mail</th>
                        <th scope="col">Role</th>
                        <th scope="col">Platné rezervace</th>
                        <th scope="col">Účet</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($uzivatele as $u): ?>
                        <tr class="<?= (int) $u['aktivni'] === 1 ? '' : 'zrusena' ?>">
                            <th scope="row"><?= e($u['prijmeni'] . ' ' . $u['jmeno']) ?></th>
                            <td><?= e($u['email']) ?></td>
                            <td><?= $u['role'] === 'spravce' ? 'správce' : 'učitel' ?></td>
                            <td><?= e($u['pocet_rezervaci']) ?></td>
                            <td>
                                <?php if ($u['role'] === 'ucitel'): ?>
                                    <form method="post" action="sprava-ucitelu.php">
                                        <?= csrfPole() ?>
                                        <input type="hidden" name="akce" value="aktivni">
                                        <input type="hidden" name="id" value="<?= e($u['id']) ?>">
                                        <input type="hidden" name="aktivni" value="<?= (int) $u['aktivni'] === 1 ? '0' : '1' ?>">
                                        <?= (int) $u['aktivni'] === 1 ? 'aktivní' : 'neaktivní' ?>
                                        <button type="submit" class="tlacitko-odkaz">
                                            <?= (int) $u['aktivni'] === 1 ? 'Deaktivovat' : 'Aktivovat' ?>
                                        </button>
                                    </form>
                                <?php else: ?>
                                    aktivní
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="karta">
        <h2>Nový účet učitele</h2>
        <form method="post" action="sprava-ucitelu.php" class="formular" novalidate>
            <?= csrfPole() ?>
            <input type="hidden" name="akce" value="novy">
            <p>
                <label for="jmeno">Jméno</label>
                <input type="text" id="jmeno" name="jmeno" value="<?= e($hodnoty['jmeno']) ?>" maxlength="60" required>
                <?php $pole = 'jmeno'; require __DIR__ . '/casti/chyba-pole.php'; ?>
            </p>
            <p>
                <label for="prijmeni">Příjmení</label>
                <input type="text" id="prijmeni" name="prijmeni" value="<?= e($hodnoty['prijmeni']) ?>" maxlength="60" required>
                <?php $pole = 'prijmeni'; require __DIR__ . '/casti/chyba-pole.php'; ?>
            </p>
            <p>
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" value="<?= e($hodnoty['email']) ?>" maxlength="190" required>
                <?php $pole = 'email'; require __DIR__ . '/casti/chyba-pole.php'; ?>
            </p>
            <p>
                <label for="heslo">Počáteční heslo</label>
                <input type="text" id="heslo" name="heslo" minlength="8" autocomplete="off" required>
                <?php $pole = 'heslo'; require __DIR__ . '/casti/chyba-pole.php'; ?>
            </p>
            <p class="napoveda">Heslo předejte učiteli osobně. Uloží se jen jako hash.</p>
            <p><button type="submit">Založit účet</button></p>
        </form>
    </section>
</div>
