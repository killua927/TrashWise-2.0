<?php
/**
 * Shared page footer.
 */
?>
</main>
</div>

<footer class="tw-footer">
    <div class="tw-footer-inner">
        <span>© <?= date('Y') ?> TrashWise – <?= e(BARANGAY_NAME) ?></span>
        <span><?= e(MUNICIPALITY) ?></span>
    </div>
</footer>

<script src="<?= asset('js/header.js') ?>"></script>
<?php if (isLoggedIn()): ?>
<script src="<?= asset('js/profile-dropdown.js') ?>"></script>
<?php endif; ?>
<?php if (!empty($extraJs)): foreach ($extraJs as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>