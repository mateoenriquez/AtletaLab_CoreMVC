<?php
$this->assign('title', 'Seguimiento del atleta');
$trainerOptions = [];
foreach ($trainers as $row) {
    $trainerOptions[$row['id']] = $row['firstName'] . ' ' . $row['lastName'];
}
$submittedTrainer = $this->getRequest()->getData('trainerId');
$selectedTrainer = (is_string($submittedTrainer) || is_int($submittedTrainer)) && isset($trainerOptions[$submittedTrainer])
    ? $submittedTrainer : $athlete['trainerId'];
$submittedReason = $this->getRequest()->getData('reason');
?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Seguimiento', ['action' => 'index']) ?></div>
<header class="workspace-heading"><div><h1><?= h($athlete['firstName'] . ' ' . $athlete['lastName']) ?></h1><p><?= h($athlete['archetype'] ?? 'Sin arquetipo') ?></p></div>
    <?php if (!$needsInitialPlan): ?><?= $this->Html->link('Crear rutina', ['action' => 'addRoutine', '?' => ['athlete' => $athlete['id']]], ['class' => 'workspace-button workspace-button--primary']) ?><?php endif; ?>
</header>
<?php if ($intake): ?><?= $this->element('Training/intake_profile') ?><?php endif; ?>
<section id="responsable" class="workspace-section"><h2>Entrenador responsable</h2>
    <?php if ($trainerOptions): ?>
        <?= $this->Form->create(null, ['url' => ['action' => 'assign', $athlete['id'], '_method' => 'POST'], 'class' => 'workspace-inline']) ?>
        <?= $this->Form->control('trainerId', ['options' => $trainerOptions, 'label' => 'Entrenador', 'value' => $selectedTrainer, 'empty' => 'Selecciona un entrenador', 'required' => true]) ?>
        <?= $this->Form->control('reason', ['label' => 'Motivo de asignación o reasignación', 'value' => is_string($submittedReason) ? $submittedReason : '', 'required' => true, 'maxlength' => 300]) ?>
        <?= $this->Form->button('Guardar responsable', ['class' => 'workspace-button workspace-button--primary']) ?>
        <?= $this->Form->end() ?>
    <?php else: ?><p class="workspace-note">Hace falta una cuenta con rol Entrenador para asignar a este atleta.</p>
        <?= $this->Html->link('Crear usuario', ['controller' => 'Users', 'action' => 'add'], ['class' => 'workspace-button']) ?><?php endif; ?>
    <?php if ($assignments): ?><details class="workspace-disclosure"><summary>Cambios de responsable</summary><ul class="workspace-list">
        <?php foreach ($assignments as $row): ?><li class="workspace-list__row"><div><strong><?= h($row['firstName'] . ' ' . $row['lastName']) ?></strong>
            <span class="workspace-list__description"><?= h($row['reason']) ?> · <?= h(\App\Service\TrainingCalendar::fromUtc($row['recordedAt'])->format('d/m/Y H:i')) ?></span></div></li><?php endforeach; ?>
    </ul></details><?php endif; ?>
</section>
<section id="evaluaciones" class="workspace-section"><h2>Evaluaciones</h2><?= $this->element('Training/evaluation_list') ?></section>
<section class="workspace-section"><h2>Historial de entrenamiento</h2><?= $this->element('Training/session_range') ?><?= $this->element('Training/history', ['showLegacyDetails' => true]) ?></section>
