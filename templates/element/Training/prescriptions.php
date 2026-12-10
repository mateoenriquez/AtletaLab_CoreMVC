<?php if ($items === []): ?>
    <p class="workspace-note">Esta versión no tiene ejercicios disponibles.</p>
<?php else: ?>
    <ol class="prescription-list">
    <?php foreach ($items as $item): ?>
        <li class="prescription-list__row"><strong><?= h($item['name']) ?></strong>
            <span><?= (int)$item['sets'] ?> × <?= (int)$item['reps'] ?> reps · <?= h(number_format($item['weight'] / 100, 2, ',', '.')) ?> kg</span></li>
    <?php endforeach; ?>
    </ol>
<?php endif; ?>
