<?php
$historyUrl = ['action' => 'session'];
$states = ['pending' => 'En revisión', 'applied' => 'Aplicada', 'rejected' => 'Rechazada', 'obsolete' => 'Obsoleta'];
?>
<?php if ($sessions === []): ?><p class="workspace-note">Todavía no hay sesiones con series registradas.</p><?php else: ?>
<ul class="workspace-list"><?php foreach ($sessions as $row): ?>
    <li class="workspace-list__row"><div><strong><?= h($row['title']) ?></strong>
        <span class="workspace-list__description"><?= h(\App\Service\TrainingCalendar::fromUtc($row['trainedAt'])->format('d/m/Y H:i')) ?> · <?= $row['isVoid'] ? 'Anulada' : 'Versión ' . (int)$row['versionNo'] ?></span></div>
        <?= $this->Html->link('Ver sesión', $historyUrl + [0 => $row['id']], ['class' => 'workspace-link']) ?></li>
<?php endforeach; ?></ul>
<?php endif; ?>
<?php if ($corrections): ?>
    <h3>Solicitudes y correcciones</h3><ul class="workspace-list">
    <?php foreach ($corrections as $row): ?><li class="workspace-list__row"><div><strong><?= h($row['reason']) ?></strong>
        <span class="workspace-list__description"><?= h($states[$row['status']]) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($row['trainedAt'])->format('d/m/Y')) ?></span></div></li><?php endforeach; ?>
    </ul>
<?php endif; ?>
<?php if ($legacy): ?>
    <details class="workspace-disclosure"><summary>Registros anteriores (<?= count($legacy) ?>)</summary>
    <p class="workspace-note">Estos registros conservan el resumen original por ejercicio.</p>
    <ul class="workspace-list"><?php foreach ($legacy as $row): ?>
        <li class="workspace-list__row"><div><strong><?= h($row['exercise']) ?></strong>
        <span class="workspace-list__description"><?= h($row['title']) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($row['loggedAt'])->format('d/m/Y')) ?></span></div>
        <span><?= (int)$row['setsCompleted'] ?> × <?= (int)$row['repsAchieved'] ?> · <?= h($row['weightUsed']) ?> kg</span>
        <?php if ($showLegacyDetails ?? false): ?><?= $this->Html->link('Ver registro', ['controller' => 'WorkoutLogs', 'action' => 'view', $row['id']], ['class' => 'workspace-link']) ?><?php endif; ?></li>
    <?php endforeach; ?></ul></details>
<?php endif; ?>
