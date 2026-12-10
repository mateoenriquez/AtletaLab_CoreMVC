<?php if ($evaluations === []): ?>
    <p class="workspace-note">Todavía no hay evaluaciones guardadas.</p>
<?php else: ?>
    <ul class="workspace-list">
    <?php foreach ($evaluations as $row): ?>
        <li class="workspace-list__row">
            <div><strong><?= h($row['title'] ?? 'Semana de entrenamiento') ?></strong>
                <span class="workspace-list__description">Lunes <?= h($row['weekStart']) ?> · versión <?= (int)$row['versionNo'] ?></span>
                <?php if (isset($row['firstName'])): ?><span class="workspace-list__description"><?= h($row['firstName'] . ' ' . $row['lastName']) ?></span><?php endif; ?>
            </div>
            <?= $this->Html->link('Ver evaluación', ['action' => 'evaluation', $row['id']], ['class' => 'workspace-link']) ?>
        </li>
    <?php endforeach; ?>
    </ul>
<?php endif; ?>
