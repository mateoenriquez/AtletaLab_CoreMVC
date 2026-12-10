<?php
$this->assign('title', 'Seguimiento del atleta');
$trainerOptions = [];
foreach ($trainers as $row) {
    $trainerOptions[$row['id']] = $row['firstName'] . ' ' . $row['lastName'];
}
?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Seguimiento', ['action' => 'index']) ?></div>
<header class="workspace-heading"><div><h1><?= h($athlete['firstName'] . ' ' . $athlete['lastName']) ?></h1><p><?= h($athlete['archetype'] ?? 'Sin arquetipo') ?></p></div>
    <?= $this->Html->link('Crear rutina', ['action' => 'addRoutine', '?' => ['athlete' => $athlete['id']]], ['class' => 'workspace-button workspace-button--primary']) ?>
</header>
<section class="workspace-section"><h2>Entrenador responsable</h2>
    <?php if ($trainerOptions): ?>
        <?= $this->Form->create(null, ['url' => ['action' => 'assign', $athlete['id'], '_method' => 'POST'], 'class' => 'workspace-inline']) ?>
        <?= $this->Form->control('trainerId', ['options' => $trainerOptions, 'label' => 'Entrenador', 'value' => $athlete['trainerId']]) ?>
        <?= $this->Form->control('reason', ['label' => 'Motivo de asignación o reasignación', 'required' => true, 'maxlength' => 300]) ?>
        <?= $this->Form->button('Guardar responsable', ['class' => 'workspace-button workspace-button--primary']) ?>
        <?= $this->Form->end() ?>
    <?php else: ?><p class="workspace-note">Crea una cuenta TRAINER para asignarle este atleta.</p><?php endif; ?>
    <?php if ($assignments): ?><details class="workspace-disclosure"><summary>Cambios de responsable</summary><ul class="workspace-list">
        <?php foreach ($assignments as $row): ?><li class="workspace-list__row"><div><strong><?= h($row['firstName'] . ' ' . $row['lastName']) ?></strong>
            <span class="workspace-list__description"><?= h($row['reason']) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($row['recordedAt'])->format('d/m/Y H:i')) ?></span></div></li><?php endforeach; ?>
    </ul></details><?php endif; ?>
</section>
<section class="workspace-section"><h2>Evaluaciones</h2><?= $this->element('Training/evaluation_list') ?></section>
<section class="workspace-section"><h2>Historial de entrenamiento</h2><?= $this->element('Training/session_range') ?><?= $this->element('Training/history') ?></section>
