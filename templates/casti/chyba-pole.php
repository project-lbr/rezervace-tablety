<?php
/**
 * Chyba u jednoho pole formuláře. Vkládá se pod <input>:
 *   <?php $pole = 'trida'; require __DIR__ . '/casti/chyba-pole.php'; ?>
 */
?>
<?php if (isset($chyby[$pole])): ?>
    <p class="chyba-pole" id="chyba-<?= e($pole) ?>"><?= e($chyby[$pole]) ?></p>
<?php endif; ?>
