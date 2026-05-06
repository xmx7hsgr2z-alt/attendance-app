<?php if (!empty($flashes)): ?>
    <div class="alert-stack">
        <?php foreach ($flashes as $type => $messages): ?>
            <?php foreach ((array) $messages as $message): ?>
                <div class="alert alert-<?= e($type) ?>"><?= e($message) ?></div>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
