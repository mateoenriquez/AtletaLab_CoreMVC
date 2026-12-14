<ul class="workspace-list">
<?php foreach ($templates as $row): ?>
    <li class="workspace-list__row"><div><strong><?= h($row['title']) ?><?= $row['isDemo'] ? ' · Demostración' : '' ?></strong>
        <span class="workspace-list__description">Versión <?= (int)$row['versionNo'] ?> · <?= $row['ieh'] === null ? 'Historial insuficiente' : 'IEH ' . h(number_format($row['ieh'], 2, ',', '.')) ?> · <?= (int)$row['perAthletes'] ?> atletas con PER · <?= (int)$row['outcomeAthletes'] ?> atletas con cierre</span></div>
        <?php if ($allowTemplateUse ?? true): ?>
            <?= $this->Html->link('Usar estructura', ['action' => 'addRoutine', $athlete['id'], '?' => ['template' => $row['id']]], ['class' => 'workspace-link']) ?>
        <?php endif; ?>
    </li>
<?php endforeach; ?>
</ul>
