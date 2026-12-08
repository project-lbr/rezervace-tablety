<?php
/** Chybová stránka. Proměnné: $titulek, $kod, $zprava. */
?>
<section class="karta chybova">
    <h1><?= e($kod) ?> · <?= e($titulek) ?></h1>
    <p><?= e($zprava) ?></p>
    <p><a href="index.php">Zpět na úvodní stránku</a></p>
</section>
