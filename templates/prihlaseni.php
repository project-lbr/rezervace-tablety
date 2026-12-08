<?php
/** Přihlašovací formulář. Proměnné: $email, $chyba. */
?>
<section class="karta prihlaseni">
    <h1>Přihlášení</h1>
    <p>Přihlaste se školním e-mailem a heslem. Účty zakládá správce ICT.</p>

    <?php if ($chyba !== ''): ?>
        <p class="zprava zprava-chyba" role="alert"><?= e($chyba) ?></p>
    <?php endif; ?>

    <form method="post" action="prihlaseni.php" class="formular">
        <?= csrfPole() ?>
        <p>
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
        </p>
        <p>
            <label for="heslo">Heslo</label>
            <input type="password" id="heslo" name="heslo" autocomplete="current-password" required>
        </p>
        <p><button type="submit">Přihlásit se</button></p>
    </form>
</section>
