<?php $this->assign('title', $athlete['firstName'] . ' ' . $athlete['lastName']); ?>
<div class="workspace-breadcrumb"><?= $this->Html->link('Mis atletas', ['action' => 'index', '#' => 'mis-atletas']) ?></div>
<header class="workspace-heading">
    <div><h1><?= h($athlete['firstName'] . ' ' . $athlete['lastName']) ?></h1><p><?= h($athlete['archetype'] ?? 'Arquetipo pendiente') ?></p></div>
    <?php if ($athlete['archetypeId'] !== null): ?>
    <?= $this->Html->link('Crear rutina', ['action' => 'addRoutine', $athlete['id']], ['class' => 'workspace-button workspace-button--primary']) ?>
    <?php endif; ?>
</header>
<?php if ($athlete['archetypeId'] === null): ?><p class="workspace-note">Administración debe asignar un arquetipo antes de publicar un plan.</p><?php endif; ?>
<?php if ($draft): ?><p class="workspace-note"><?= $this->Html->link('Continuar borrador', ['action' => 'addRoutine', $athlete['id'], '?' => ['draft' => '1']]) ?> · Guardado el <?= h(\App\Service\TrainingCalendar::fromUtc($draft['savedAt'])->format('d/m/Y H:i')) ?></p><?php endif; ?>
<section class="workspace-section"><h2>Rutinas</h2><?= $this->element('Training/routine_list') ?></section>
<section class="workspace-section"><h2>Evaluaciones</h2><?= $this->element('Training/evaluation_list') ?></section>
<section class="workspace-section"><h2>Historial de entrenamiento</h2><?= $this->element('Training/session_range') ?><?= $this->element('Training/history') ?></section>
