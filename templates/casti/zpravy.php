<?php
/**
 * Zprávy po přesměrování (flash) a seznam chyb formuláře.
 *
 * $zpravy: [['typ' => 'ok'|'chyba', 'text' => '...'], ...]
 * $chybyFormulare: volitelný seznam chyb, které se týkají celého formuláře
 * (třeba kolize), ne jednoho pole.
 */
?>
<?php foreach ($zpravy as $zprava): ?>
    <p class="zprava zprava-<?= $zprava['typ'] === 'ok' ? 'ok' : 'chyba' ?>" role="<?= $zprava['typ'] === 'ok' ? 'status' : 'alert' ?>">
        <?= e($zprava['text']) ?>
    </p>
<?php endforeach; ?>

<?php if (!empty($chybyFormulare)): ?>
    <div class="zprava zprava-chyba" role="alert">
        <p><strong><?= e($nadpisChyb ?? 'Akci nejde provést:') ?></strong></p>
        <ul>
            <?php foreach ($chybyFormulare as $text): ?>
                <li><?= e($text) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
