<?php $this->assign('title', $athlete['firstName'] . ' ' . $athlete['lastName']); ?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Mis atletas', ['action' => 'index', '#' => 'mis-atletas']) ?></div>
<header class="workspace-heading">
    <div><h1><?= h($athlete['firstName'] . ' ' . $athlete['lastName']) ?></h1><p><?= h($athlete['archetype'] ?? 'Arquetipo pendiente') ?></p></div>
    <?php if ($athlete['archetypeId'] !== null && !$needsIntakeReview): ?>
    <?= $this->Html->link($needsInitialPlan ? 'Preparar primer plan' : 'Crear rutina', ['action' => 'addRoutine', $athlete['id']], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php endif; ?>
</header>
<?php if ($athlete['archetypeId'] === null): ?><p class="workspace-note">Administración debe asignar un arquetipo antes de publicar un plan.</p><?php endif; ?>
<?php if ($intake): ?><?= $this->element('Training/intake_profile') ?><?php endif; ?>
<?php if ($needsInitialPlan): ?>
    <?php if (!$needsIntakeReview): ?><details class="workspace-disclosure"><summary>Ajustar revisión inicial</summary><?php endif; ?>
    <?= $this->Form->create(null, ['url' => ['action' => 'reviewIntake', $athlete['id'], '_method' => 'POST'], 'class' => 'workspace-inline']) ?>
    <?= $this->Form->control('archetypeId', ['label' => 'Arquetipo confirmado', 'options' => $intakeOptions, 'default' => $athlete['archetypeId'], 'required' => true]) ?>
    <?= $this->Form->button('Guardar revisión inicial', ['class' => 'workspace-button workspace-button--primary']) ?>
    <?= $this->Form->end() ?>
    <?php if (!$needsIntakeReview): ?></details><?php endif; ?>
<?php endif; ?>
<?php if ($draft): ?><p class="workspace-note"><?= $this->Html->link('Continuar borrador', ['action' => 'addRoutine', $athlete['id'], '?' => ['draft' => '1']]) ?> · Guardado el <?= h(\App\Service\TrainingCalendar::fromUtc($draft['savedAt'])->format('d/m/Y H:i')) ?></p><?php endif; ?>
<section class="workspace-section"><h2>Rutinas</h2><?= $this->element('Training/routine_list') ?></section>
<section class="workspace-section"><h2>Evaluaciones</h2><?= $this->element('Training/evaluation_list') ?></section>
<section class="workspace-section"><h2>Historial de entrenamiento</h2><?= $this->element('Training/session_range') ?><?= $this->element('Training/history') ?></section>
