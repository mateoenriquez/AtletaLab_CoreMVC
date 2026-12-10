<?php if ($entries === []): ?>
    <p class="workspace-note">Ninguna serie vigente en esta versión.</p>
<?php else: ?>
    <dl class="exercise-results">
    <?php foreach ($entries as $id => $entry): ?>
        <div class="exercise-results__entry">
            <dt><?= h($items[$id]['name'] ?? 'Ejercicio') ?></dt>
            <dd>
                <span class="exercise-results__rpe">RPE <?= h($entry['rpe']) ?></span>
                <?php if ($entry['sets'] === []): ?><span>Sin series completadas</span><?php endif; ?>
                <?php foreach ($entry['sets'] as $set): ?>
                    <span><?= h(number_format($set['weight'] / 100, 2, ',', '.')) ?> kg × <?= (int)$set['reps'] ?><?= $set['warmup'] ? ' (calentamiento)' : '' ?></span>
                <?php endforeach; ?>
            </dd>
        </div>
    <?php endforeach; ?>
    </dl>
<?php endif; ?>
